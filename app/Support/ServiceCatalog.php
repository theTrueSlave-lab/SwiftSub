<?php

namespace App\Support;

class ServiceCatalog
{
    public static function dataPlanIds(): array
    {
        return [
            'mtn-sme-500mb',
            'mtn-sme-1gb',
            'mtn-cg-2gb',
            'mtn-gifting-5gb',
            'airtel-cg-500mb',
            'airtel-cg-1gb',
            'airtel-cg-2gb',
            'glo-cg-1gb',
            'glo-cg-2.5gb',
            'glo-sme-5gb',
            '9mobile-cg-500mb',
            '9mobile-cg-1.5gb',
            '9mobile-cg-2gb',
        ];
    }

    public static function cablePackageIds(): array
    {
        return [
            'dstv-padi',
            'dstv-yanga',
            'dstv-confam',
            'dstv-compact',
            'gotv-smallie',
            'gotv-jinja',
            'gotv-jolli',
            'gotv-max',
            'startimes-nova',
            'startimes-basic',
            'startimes-classic',
            'startimes-smart',
        ];
    }

    public static function educationProductIds(): array
    {
        return [
            'waec-result-checker',
            'waec-registration',
            'neco-token',
            'nabteb-token',
            'jamb-epin',
            'jamb-de-epin',
        ];
    }
}
