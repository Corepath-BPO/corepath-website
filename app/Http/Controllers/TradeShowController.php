<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Http\Requests\StoreTradeShowLeadRequest;
use App\Support\LeadIntake;
use App\Support\TradeShow;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The trade show page at /ibs -- where the booth's QR code lands -- and the
 * leads it collects.
 *
 * The show itself lives in config/events.php. Every lead is tagged with the
 * show's name, so the pipeline can say what the booth actually brought in.
 */
class TradeShowController extends Controller
{
    public function show(): Response
    {
        abort_unless(TradeShow::isPublished(), 404);

        $show = config('events.show');
        $phase = TradeShow::phase();

        return Inertia::render('public/TradeShow', [
            'show' => [
                'name' => $show['name'],
                'short_name' => $show['short_name'],
                'website' => $show['website'],
                'city' => $show['city'],
                'venue' => $show['venue'],
                'booth' => $show['booth'],
                'dates' => TradeShow::dates(),
                'offer' => $show['offer'],
                'hero' => $show['hero'][$phase],
                'points' => $show['points'],
                'roles' => $show['roles'],
                'systems' => $show['systems'],
                'form' => $show['form'],
            ],
            'phase' => $phase,
            'meetingOptions' => TradeShow::meetingOptions(),
        ]);
    }

    public function store(StoreTradeShowLeadRequest $request): RedirectResponse
    {
        abort_unless(TradeShow::isPublished(), 404);

        LeadIntake::record(
            $request,
            [
                ...$request->safe()->except(['meeting', 'message']),
                'name' => $request->displayName(),
                'industry' => ConsultationIndustry::Construction,
                'heard_about_us' => config('events.show.short_name'),
                'message' => $request->leadMessage(),
            ],
            ConsultationRequestType::TradeShow,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thank you. We have your details and will confirm a time with you by email within one business day.'),
        ]);

        return back();
    }
}
