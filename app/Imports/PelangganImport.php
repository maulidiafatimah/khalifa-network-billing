<?php

namespace App\Imports;

use App\Models\Pelanggan;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Carbon\Carbon;

class PelangganImport implements ToModel, WithHeadingRow, SkipsEmptyRows
{
   public function model(array $row)
{
    $joinDate = null;

    if (!empty($row['join_date'])) {
        try {
            $joinDate = \Carbon\Carbon::createFromFormat('d/m/Y', $row['join_date'])->format('Y-m-d');
        } catch (\Exception $e) {
            $joinDate = null;
        }
    }

    return new Pelanggan([
        'username' => $row['username'] ?? null,
        'nama' => $row['nama'] ?? null,
        'phone' => $row['phone'] ?? null,
        'email' => $row['email'] ?? null,
        'alamat' => $row['alamat'] ?? null,
        'package_id' => $row['package_id'] ?? null,
        'package_name' => $row['package_name'] ?? null,
        'status' => $row['status'] ?? null,
        'join_date' => $joinDate,
    ]);
}
}