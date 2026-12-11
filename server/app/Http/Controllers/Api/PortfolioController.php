<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PortfolioRecord;
use App\Services\AuditTrail;
use App\Services\PortfolioSharing;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        return PortfolioRecord::where('user_id', $request->user()->id)->latest()->paginate(20)
            ->through(fn ($record) => PortfolioSharing::forOwner($record));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required','string','min:4','max:180'],
            'description' => ['required','string','min:20','max:4000'],
            'skills' => ['required','array','min:1','max:12'],
            'skills.*' => ['string','max:40'],
            'evidence_url' => ['nullable','url:http,https','max:2048'],
            'visibility' => ['required','in:private,tenant,connections,link'],
        ]);
        $record = new PortfolioRecord($data + [
            'public_id' => (string) Str::uuid(), 'tenant_id' => $request->user()->current_tenant_id,
            'user_id' => $request->user()->id, 'verification_status' => 'unverified',
        ]);
        PortfolioSharing::setAudience($record,$data['visibility']);
        return response()->json(PortfolioSharing::forOwner($record),201);
    }

    public function visibility(Request $request, string $publicId)
    {
        $data = $request->validate(['visibility' => ['required','in:private,tenant,connections,link'], 'rotate' => ['sometimes','boolean']]);
        $record = PortfolioRecord::where('user_id', $request->user()->id)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
        PortfolioSharing::setAudience($record,$data['visibility'],$request->boolean('rotate'));
        $event = $data['visibility'] === 'link' && $request->boolean('rotate') ? 'portfolio.link_rotated' : 'portfolio.visibility_changed';
        AuditTrail::record($request->user(), $event, $publicId);
        return response()->json(PortfolioSharing::forOwner($record));
    }
}
