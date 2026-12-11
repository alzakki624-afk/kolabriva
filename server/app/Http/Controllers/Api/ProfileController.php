<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserProfile;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['sometimes','required','string','min:2','max:120'],
            'faculty' => ['sometimes','nullable','string','max:140'],
            'study_program' => ['sometimes','nullable','string','max:140'],
            'semester' => ['sometimes','nullable','integer','min:1','max:20'],
            'bio' => ['sometimes','nullable','string','max:1000'],
            'skills' => ['sometimes','array','max:30'],
            'skills.*' => ['string','min:2','max:40'],
            'interests' => ['sometimes','array','max:20'],
            'interests.*' => ['string','min:2','max:60'],
            'availability' => ['sometimes','array:hours_per_week,work_modes'],
            'availability.hours_per_week' => ['nullable','integer','between:0,168'],
            'availability.work_modes' => ['sometimes','array','max:3'],
            'availability.work_modes.*' => ['string','distinct','in:remote,hybrid,on_site'],
            'visibility' => ['sometimes','in:tenant,private'],
        ]);
        $user = $request->user();
        if (array_key_exists('name', $data)) {
            $user->forceFill(['name' => $data['name']])->save();
            unset($data['name']);
        }
        $profile = UserProfile::lockForOwner($user);
        if (!empty($data['availability'])) {
            $data['availability'] = array_replace($profile->availability ?? [], $data['availability']);
        }
        $profile->fill($data);
        $profile->save();
        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $profile->avatar_url,
            'faculty' => $profile->faculty,
            'study_program' => $profile->study_program,
            'semester' => $profile->semester,
            'bio' => $profile->bio,
            'skills' => $profile->skills ?? [],
            'interests' => $profile->interests ?? [],
            'visibility' => $profile->visibility,
            'availability' => $profile->availability ?? [],
        ]);
    }
}
