<?php

declare(strict_types=1);

namespace App\Support;

/** The industries a person can say they work in or want to, for the profile and the platform's figures. */
final class Industries
{
    /** @return array<string, string> Key => name, in the person's language. */
    public static function options(): array
    {
        return [
            'software' => __('Software and IT'),
            'finance' => __('Finance and insurance'),
            'healthcare' => __('Healthcare'),
            'engineering' => __('Engineering and manufacturing'),
            'retail' => __('Retail and e-commerce'),
            'logistics' => __('Logistics and transport'),
            'marketing' => __('Marketing and media'),
            'education' => __('Education and research'),
            'consulting' => __('Consulting'),
            'hospitality' => __('Hospitality and tourism'),
            'public' => __('Public sector'),
            'other' => __('Other'),
        ];
    }
}
