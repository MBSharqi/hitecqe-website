<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class SiteSetting extends Model
{
    protected $fillable = [
        'email',
        'notification_email',
        'phone',
        'phone_link',
        'facebook_url',
        'instagram_url',
        'address',
        'hours',
        'response_note',
    ];

    public static function current(): self
    {
        $settings = new static;
        $defaults = Arr::only(config('content.settings', []), $settings->getFillable());

        return static::query()->firstOrCreate(
            ['id' => 1],
            $defaults
        );
    }

    public function resolved(): array
    {
        $defaults = config('content.settings', []);
        $email = $this->email ?: ($defaults['email'] ?? '');
        $phone = $this->phone ?: ($defaults['phone'] ?? '');
        $whatsappNumber = preg_replace('/\D/', '', (string) $this->phone_link);

        return [
            'email' => $email,
            'notification_email' => $this->notification_email
                ?: ($defaults['notification_email'] ?? $email),
            'phone' => $phone,
            'phone_link' => preg_replace('/[^\d+]/', '', $whatsappNumber ? $this->phone_link : $phone),
            'whatsapp_url' => $whatsappNumber ? 'https://wa.me/'.$whatsappNumber : null,
            'facebook_url' => $this->facebook_url,
            'instagram_url' => $this->instagram_url,
            'address' => $this->address ?: ($defaults['address'] ?? ''),
            'hours' => $this->hours ?: ($defaults['hours'] ?? ''),
            'response_note' => $this->response_note ?: ($defaults['response_note'] ?? ''),
        ];
    }
}
