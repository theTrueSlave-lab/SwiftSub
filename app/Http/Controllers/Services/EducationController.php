<?php

namespace App\Http\Controllers\Services;

use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Education pin flow: Exam (WAEC ₦5,150 | NECO ₦2,120 | NABTEB ₦860) →
 * Quantity (1–5 pins per transaction) → PIN.
 */
class EducationController extends AbstractServiceController
{
    protected const MAX_PINS = 5;

    protected function view(): string
    {
        return 'services.education';
    }

    protected function viewData(): array
    {
        $rawExams = Service::active()
                ->category(Service::CATEGORY_EDUCATION)
                ->orderBy('selling_price', 'desc')
                ->get()
                ->map(fn (Service $s) => [
                    'id'    => $s->id,
                    'name'  => $s->name,
                    'price' => (float) $s->selling_price,
                    'logo'  => \App\Support\BrandLogos::urlFor($s->network_or_provider),
                    'dedup_key' => strtolower($s->name),
                ]);

        // Only cheapest of same exam
        $cheapestExams = $rawExams
            ->groupBy('dedup_key')
            ->map(fn($g) => $g->sortBy('price')->first())
            ->values();

        return [
            'exams'    => $cheapestExams,
            'maxPins'  => self::MAX_PINS,
        ];
    }

    protected function rules(Request $request): array
    {
        return [
            'exam_id'  => ['required', 'integer', 'exists:services,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_PINS],
        ];
    }

    protected function resolveService(Request $request): Service
    {
        return Service::active()
            ->category(Service::CATEGORY_EDUCATION)
            ->whereKey((int) $request->input('exam_id'))
            ->firstOrFail();
    }

    protected function recipientDetails(Request $request, Service $service): array
    {
        return [
            'exam'     => $service->name,
            'quantity' => (int) $request->input('quantity'),
        ];
    }

    protected function amount(Request $request, Service $service): float
    {
        return (float) $service->selling_price * (int) $request->input('quantity');
    }

    protected function vendorPayload(Request $request, Service $service): array
    {
        return [
            'service'   => 'education',
            'exam'      => $service->name,
            'quantity'  => (int) $request->input('quantity'),
            'recipient' => $this->recipientDetails($request, $service),
        ];
    }
}
