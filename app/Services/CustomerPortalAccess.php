<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\WhatsAppReminderRecipient as Recipient;

class CustomerPortalAccess
{
    public function __construct(private WhatsAppReminderService $reminders) {}

    public function phone($value): ?string
    {
        return $this->reminders->normalizePhone($value);
    }

    public function allowed(Pelanggan $customer, string $phone): bool
    {
        if ($this->phone($customer->phone) !== $phone) return false;
        if (!(bool) config('khalifa_whatsapp.test_mode', true)) return true;

        return Recipient::where('customer_id', $customer->id)
            ->where('phone', $phone)
            ->where('enabled', true)
            ->where('testing_enabled', true)->exists();
    }

    // Raw database uniqueness does not catch 08... vs +628... duplicates.
    // Reject ambiguous identities; do not select the first arbitrary customer.
    // Read in batches to avoid loading the whole customer table into memory.
    public function uniqueCustomer(string $phone): ?Pelanggan
    {
        $id = null;
        foreach (Pelanggan::whereNotNull('phone')->select('id', 'phone')->lazyById(250) as $row) {
            if ($this->phone($row->phone) !== $phone) continue;
            if ($id !== null) return null;
            $id = $row->id;
        }
        if ($id === null) return null;
        $customer = Pelanggan::find($id);
        return $customer && $this->allowed($customer, $phone) ? $customer : null;
    }

    public function sessionCustomer($identity): ?Pelanggan
    {
        if (!is_array($identity) || !isset($identity['id'], $identity['phone'], $identity['until'], $identity['last'])
            || !is_string($identity['phone']) || time() >= (int) $identity['until']
            || time() - (int) $identity['last'] > 1800) return null;
        $customer = Pelanggan::find($identity['id']);
        if (!$customer || !$this->allowed($customer, $identity['phone'])) return null;
        return $customer;
    }
}
