<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicPortfolioController extends Controller
{
    public function __invoke(Request $request, string $publicId)
    {
        $token = $request->input('token');
        abort_unless(is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token),404);
        $digest = hash('sha256',$token);
        return DB::connection('pgsql')->transaction(function () use ($publicId,$digest) {
            DB::connection('pgsql')->select("SELECT set_config('app.portfolio_share', ?, true)",[$digest]);
            $record = DB::connection('pgsql')->table('portfolio_records')->where('public_id',$publicId)
                ->where('visibility','link')->where('share_digest',$digest)->first(['tenant_id','title','description','skills','verification_status']);
            abort_unless($record,404);
            abort_if(DB::connection('pgsql')->table('campus_modules')->where('tenant_id',$record->tenant_id)
                ->where('module_key','portfolio')->where('state','!=','active')->exists(),404);
            unset($record->tenant_id);
            $record->skills = json_decode($record->skills,true);
            return response()->json($record)->header('X-Robots-Tag','noindex, nofollow');
        });
    }
}
