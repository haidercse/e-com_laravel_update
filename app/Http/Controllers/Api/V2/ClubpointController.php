<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\ClubPoint;
use App\Http\Resources\V2\ClubpointCollection;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;

class ClubpointController extends Controller
{

    public function get_list($id)
    {
        // Club points are provided by the club point addon; its table may not be installed.
        if (!\Illuminate\Support\Facades\Schema::hasTable('club_points')) {
            return response()->json(['data' => [], 'success' => true, 'status' => 200]);
        }

        $club_points = ClubPoint::where('user_id', $id)->latest()->paginate(10);

        return new ClubpointCollection($club_points);
    }

    public function convert_into_wallet(Request $request)
    {
        $club_point_convert_rate = get_setting( 'club_point_convert_rate');
        $club_point = \Illuminate\Support\Facades\Schema::hasTable('club_points') ? ClubPoint::find($request->id) : null;
        if (!$club_point || !$club_point_convert_rate || $club_point->convert_status == 1) {
            return response()->json([
                'success' => false,
                'message' => translate('Club point cannot be converted')
            ]);
        }
        $wallet = new Wallet;
        $wallet->user_id = $request->user_id;
        $wallet->amount = floatval($club_point->points / $club_point_convert_rate);
        $wallet->payment_method = 'Club Point Convert';
        $wallet->payment_details = 'Club Point Convert';
        $wallet->save();
        $user = User::find($request->user_id);
        $user->balance = $user->balance + floatval($club_point->points / $club_point_convert_rate);
        $user->save();
        $club_point->convert_status = 1;
        $club_point->save();

        return response()->json([
            'success' => true,
            'message' => translate('Successfully converted')
        ]);
    }

}
