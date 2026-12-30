<?php

namespace App\Services;

use Illuminate\Support\Facades\{Crypt,DB,Hash,Schema};
use RuntimeException;

class DatabaseBackupService
{
    // FK parent-first; delete in reverse. Operational/session tables are not exported.
    public const TABLES = [
        'users','packages','service_points','settings','customers','payments','collectors','collector_customers',
        'collector_payment_submissions','collector_deposits','collector_deposit_items',
        'whatsapp_gateway_settings','whatsapp_reminder_recipients','whatsapp_reminders','genieacs_device_links',
    ];
    private const MAX_JSON = 8 * 1024 * 1024;
    public const MAX_FILE = 16 * 1024 * 1024;

    private function schema(): array
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'mysql') throw new RuntimeException('Backup web hanya mendukung MySQL.');
        $meta = [];
        foreach (self::TABLES as $table) {
            $engine = $db->selectOne('SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]);
            if (!$engine || strtoupper($engine->engine)!=='INNODB') throw new RuntimeException('Struktur database tidak didukung.');
            $columns = $db->select('SELECT COLUMN_NAME AS col, COLUMN_TYPE AS type, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS def, EXTRA AS extra FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION',[$table]);
            if (!$columns) throw new RuntimeException('Struktur database tidak lengkap.');
            $meta[$table] = array_map(fn($x)=>(array)$x,$columns);
        }
        return $meta;
    }

    private function snapshot(array $schema): array
    {
        $data = []; $bytes = 0; $count = 0;
        foreach (self::TABLES as $table) {
            $rows = [];
            // Every supported table has an id; ordering reproducible.
            foreach (DB::table($table)->orderBy('id')->cursor() as $row) {
                $row = (array)$row;
                $bytes += strlen(json_encode($row,JSON_THROW_ON_ERROR));
                if (++$count > 50000 || $bytes > self::MAX_JSON) throw new RuntimeException('Database terlalu besar untuk backup web. Gunakan backup server.');
                $rows[] = $row;
            }
            $data[$table] = $rows;
        }
        return ['format'=>'khalifa-db-v1','created_at'=>now()->toIso8601String(),'database'=>DB::getDatabaseName(),'schema'=>$schema,'data'=>$data];
    }

    private function encode(array $snapshot): string
    {
        $json = json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        if (strlen($json)>self::MAX_JSON) throw new RuntimeException('Backup terlalu besar.');
        $file = Crypt::encryptString($json);
        if (strlen($file)>self::MAX_FILE) throw new RuntimeException('Backup terlalu besar.');
        return $file;
    }

    public function backup(): string
    {
        $schema = $this->schema();
        // MySQL repeatable-read snapshot, no changes to the live DB.
        DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        return $this->encode(DB::transaction(fn()=>$this->snapshot($schema)));
    }

    private function validateSnapshot(string $file, $admin, string $password): array
    {
        if (!$this->available()) throw new RuntimeException('Restore belum diaktifkan atau driver sesi tidak sesuai.');
        if (strlen($file)>self::MAX_FILE) throw new RuntimeException('Backup terlalu besar.');
        $schema = $this->schema();
        foreach (['customer_portal_otps','customer_portal_limits',config('session.table','sessions')] as $table) {
            $meta = DB::selectOne('SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]);
            if (!$meta || strtoupper($meta->engine)!=='INNODB') throw new RuntimeException('Tabel sesi tidak mendukung transaksi.');
        }
        $json = Crypt::decryptString($file);
        if (strlen($json)>self::MAX_JSON) throw new RuntimeException('Backup terlalu besar.');
        $snapshot = json_decode($json,true,512,JSON_THROW_ON_ERROR);
        if (($snapshot['format']??null)!=='khalifa-db-v1' || ($snapshot['schema']??null)!==$schema || ($snapshot['database']??null)!==DB::getDatabaseName()
            || !is_array($snapshot['data']??null) || array_keys($snapshot['data'])!==self::TABLES) {
            throw new RuntimeException('Format atau struktur backup tidak sesuai.');
        }
        $data = $snapshot['data'];
        $validAdmin = false; $count = 0;
        foreach (self::TABLES as $table) {
            if (!is_array($data[$table])) throw new RuntimeException('Isi backup tidak valid.');
            $keys = array_column($schema[$table],'col'); sort($keys);
            foreach ($data[$table] as $row) {
                if (!is_array($row) || ++$count>50000) throw new RuntimeException('Isi backup tidak valid.');
                $actual = array_keys($row); sort($actual);
                if ($actual!==$keys) throw new RuntimeException('Kolom backup berbeda.');
                if ($table==='users' && (int)$row['id']===(int)$admin->id && $row['username']===$admin->username
                    && $row['role']==='admin' && Hash::check($password,$row['password'])) $validAdmin=true;
            }
        }
        if (!$validAdmin) throw new RuntimeException('Akun Admin yang sama harus tersedia di backup dengan password yang sesuai.');
        // Never delete a parent that can cascade into unknown/unmanaged tables.
        $links = DB::select('SELECT TABLE_NAME AS child, TABLE_SCHEMA AS child_schema, REFERENCED_TABLE_NAME AS parent, REFERENCED_TABLE_SCHEMA AS parent_schema FROM information_schema.KEY_COLUMN_USAGE WHERE (TABLE_SCHEMA=DATABASE() OR REFERENCED_TABLE_SCHEMA=DATABASE()) AND REFERENCED_TABLE_NAME IS NOT NULL');
        foreach ($links as $link) {
            if (in_array($link->parent,self::TABLES,true) && (!in_array($link->child,self::TABLES,true) || $link->child_schema!==DB::getDatabaseName())) {
                throw new RuntimeException('Terdapat relasi tabel tambahan. Gunakan restore server.');
            }
            if (in_array($link->child,self::TABLES,true) && (!in_array($link->parent,self::TABLES,true) || $link->parent_schema!==DB::getDatabaseName())) {
                throw new RuntimeException('Terdapat relasi tabel tambahan. Gunakan restore server.');
            }
        }
        return $snapshot;
    }

    public function available(): bool
    {
        return (bool) config('khalifa_backup.allow_restore')
            && config('session.driver')==='database'
            && (!config('session.connection') || config('session.connection')===config('database.default'));
    }

    public function preview(string $file, $admin, string $password): array
    {
        $snapshot = $this->validateSnapshot($file,$admin,$password);
        $data = $snapshot['data'];
        return [
            'created_at' => $snapshot['created_at'] ?? 'Tidak diketahui',
            'customers' => count($data['customers']),
            'payments' => count($data['payments']),
            'users' => count($data['users']),
            'collectors' => count($data['collectors']),
            'total_rows' => array_sum(array_map('count',$data)),
        ];
    }

    public function restore(string $file, $admin, string $password): void
    {
        $gate = app(RestoreGate::class);
        $gate->assertExclusive();
        $snapshot = $this->validateSnapshot($file,$admin,$password);
        $data = $snapshot['data'];
        if (Schema::hasTable('jobs') && DB::table('jobs')->exists()) {
            throw new RuntimeException('Terdapat pekerjaan asinkron yang belum selesai.');
        }
        $triggers=DB::select('SELECT EVENT_OBJECT_TABLE AS table_name FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()');
        foreach ($triggers as $trigger) {
            if (in_array($trigger->table_name,self::TABLES,true)) throw new RuntimeException('Trigger khusus perlu restore operator.');
        }
        $node = app(WhatsAppNodeClient::class);
        $lease = null;
        try {
            // A previously timed-out HTTP send may still be running in Node.
            // Pausing the gateway rejects new sends and checks outstanding work.
            if (trim((string)config('khalifa_whatsapp.token')) !== '') {
                $lease = bin2hex(random_bytes(32));
                if (($node->quiesce($lease)['state'] ?? '') !== 'paused') {
                    throw new RuntimeException('Gateway WA masih memproses pesan atau belum terjangkau.');
                }
            }
            // Persist a recovery backup BEFORE modifying any row. Private filesystem, not public.
            $recovery = $this->backup();
            $directory = storage_path('app/private/khalifa-backups');
            if (!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)) throw new RuntimeException('Penyimpanan backup tidak tersedia.');
            $path = $directory.'/before-restore-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(8)).'.knbackup';
            $handle = fopen($path,'xb');
            if (!$handle) throw new RuntimeException('Backup pemulihan gagal.');
            try {
                if (fwrite($handle,$recovery)!==strlen($recovery) || !fflush($handle)) throw new RuntimeException('Backup pemulihan gagal.');
            } finally { fclose($handle); }
            @chmod($path,0600);
            if (hash_file('sha256',$path)!==hash('sha256',$recovery)) throw new RuntimeException('Verifikasi backup pemulihan gagal.');
            unset($recovery);

            $gate->assertExclusive();
            DB::transaction(function () use ($data) {
                foreach (array_reverse(self::TABLES) as $table) DB::table($table)->delete();
                foreach (self::TABLES as $table) {
                    foreach (array_chunk($data[$table],100) as $chunk) DB::table($table)->insert($chunk);
                    if (DB::table($table)->count()!==count($data[$table])) throw new RuntimeException('Jumlah record tidak sesuai.');
                }
                // No automatic replay, restored sessions, OTP or remembered login.
                DB::table('whatsapp_gateway_settings')->update(['auto_queue'=>false,'auto_send'=>false,'auto_invoice'=>false,'worker_seen_at'=>null]);
                DB::table('whatsapp_reminder_recipients')->update(['enabled'=>false,'invoice_enabled'=>false,'testing_enabled'=>false]);
                DB::table('whatsapp_reminders')->whereIn('status',['Queued','Opened','Failed','Sending','Uncertain'])->update(['status'=>'Cancelled','note'=>'Dibatalkan saat restore. Periksa sebelum membuat pengiriman baru.']);
                DB::table('users')->update(['remember_token'=>null]);
                DB::table('customer_portal_otps')->delete();
                DB::table('customer_portal_limits')->delete();
                DB::table(config('session.table','sessions'))->delete();
            });
        } finally {
            if ($lease !== null) $node->resume($lease);
        }
    }
}
