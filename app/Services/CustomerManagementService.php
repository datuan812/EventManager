<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CustomerManagementService
{
    public function save(Customer $customer, array $data, User $actor): Customer
    {
        return DB::transaction(function () use ($customer, $data, $actor): Customer {
            if ($customer->exists) {
                $customer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            }
            $created = ! $customer->exists;
            if ($created) {
                do {
                    $code = 'KH'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
                } while (Customer::withTrashed()->where('code', $code)->exists());
                $customer->code = $code;
            }
            $customer->fill($data)->save();
            $this->audit($actor, $customer, $created ? 'customer.created' : 'customer.updated', array_keys($data));

            return $customer;
        });
    }

    public function changeStatus(Customer $customer, string $status, User $actor): void
    {
        DB::transaction(function () use ($customer, $status, $actor): void {
            $customer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $customer->update(['status' => $status]);
            $this->audit($actor, $customer, 'customer.status_changed', ['status']);
        });
    }

    public function saveContact(Customer $customer, ?CustomerContact $contact, array $data, User $actor): CustomerContact
    {
        return DB::transaction(function () use ($customer, $contact, $data, $actor): CustomerContact {
            $customer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if ($contact) {
                $contact = $customer->contacts()->whereKey($contact->id)->lockForUpdate()->firstOrFail();
            } else {
                $contact = new CustomerContact;
                $contact->customer_id = $customer->id;
            }
            $created = ! $contact->exists;
            if ($data['status'] !== 'ACTIVE') {
                $data['is_primary'] = false;
            }
            if ($data['is_primary']) {
                $others = $customer->contacts()->where('is_primary', true)->when($contact->exists, fn ($query) => $query->whereKeyNot($contact->id))->lockForUpdate()->get();
                foreach ($others as $other) {
                    $other->update(['is_primary' => false]);
                    $this->audit($actor, $other, 'customer_contact.primary_removed', ['is_primary']);
                }
            }
            $contact->fill($data)->save();
            $this->audit($actor, $contact, $created ? 'customer_contact.created' : 'customer_contact.updated', array_keys($data));

            return $contact;
        });
    }

    /** @param list<string> $fields */
    private function audit(User $actor, Customer|CustomerContact $subject, string $action, array $fields): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->id,
            'changes' => ['fields' => $fields],
            'ip_address' => request()->ip(),
        ]);
    }
}
