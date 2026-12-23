<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class WebQuoteController extends Controller
{
    private const TABLE = 'website_quotes';

    private function inbox()
    {
        if (!Schema::hasTable(self::TABLE)) {
            try {
                Schema::create(self::TABLE, function (Blueprint $table) {
                    $table->id();
                    $table->string('reference', 32)->unique();
                    $table->char('access_hash', 64)->unique();
                    $table->string('name', 80);
                    $table->string('phone', 25);
                    $table->string('service', 60);
                    $table->string('origin', 70);
                    $table->string('destination', 70);
                    $table->text('message');
                    $table->text('offer')->nullable();
                    $table->timestamps();
                });
            } catch (\Throwable $e) {
                if (!Schema::hasTable(self::TABLE)) throw $e;
            }
        }
        return DB::table(self::TABLE);
    }

    public function submit(Request $request)
    {
        abort_unless($request->isJson(), 415);
        $data = $request->validate([
            'name'=>'required|string|max:80', 'phone'=>['required','string','regex:/^[+0-9 ().-]{7,25}$/'],
            'service'=>'required|string|max:60', 'origin'=>'required|string|max:70',
            'destination'=>'required|string|max:70','message'=>'required|string|max:1200',
            'website'=>'prohibited', 'key'=>'required|string|size:64|regex:/^[a-f0-9]+$/',
        ]);
        abort_if(strlen(preg_replace('/\D/', '', $data['phone'])) < 7, 422);
        $hash = hash('sha256', $data['key']);
        unset($data['key'], $data['website']);
        $ref = 'CP-' . strtoupper(bin2hex(random_bytes(6)));
        $this->inbox()->insertOrIgnore($data + [
            'access_hash'=>$hash,'reference'=>$ref,'created_at'=>now(),'updated_at'=>now()
        ]);
        $saved = $this->inbox()->where('access_hash', $hash)->firstOrFail();
        foreach ($data as $field=>$value) abort_if($saved->$field !== $value, 409);
        return response()->json(['reference'=>$saved->reference])->header('Cache-Control','no-store');
    }

    public function lookup(Request $request)
    {
        abort_unless($request->isJson(), 415);
        $request->validate(['key'=>'required|string|size:64|regex:/^[a-f0-9]+$/']);
        $row = $this->inbox()->where('access_hash',hash('sha256',$request->input('key')))->firstOrFail();
        return response()->json(['reference'=>$row->reference,'service'=>$row->service,
            'offer'=>json_decode($row->offer ?? 'null', true)])->header('Cache-Control','no-store');
    }

    public function index(Request $request)
    {
        $query = $this->inbox();
        if ($request->filled('ref')) $query->where('reference',trim($request->input('ref')));
        $quotes = $query->orderByRaw('CASE WHEN offer IS NULL THEN 0 ELSE 1 END')->latest('id')->paginate(15)->withQueryString();
        return view('inquiries.website', compact('quotes'));
    }

    public function publish(Request $request, int $id)
    {
        $price = 'required|numeric|decimal:0,2|between:0,999999999';
        $data = $request->validate([
            'freight'=>$price,'customs'=>$price,'delivery'=>$price,'other'=>$price,
            'valid'=>'required|date_format:Y-m-d|after_or_equal:today',
            'terms'=>'required|string|max:400','mode'=>'required|in:Air,Sea,Road,Other',
        ]);
        $cents = 0;
        foreach (['freight','customs','delivery','other'] as $field) {
            $cents += (int) round($data[$field]*100);
        }
        abort_if($cents <= 0, 422, 'Enter a positive quote total.');
        $data['total'] = $cents / 100;
        $this->inbox()->where('id',$id)->firstOrFail();
        $this->inbox()->where('id',$id)->update(['offer'=>json_encode($data, JSON_THROW_ON_ERROR),'updated_at'=>now()]);
        return back()->with('success','Quote published to the customer’s private quote page.');
    }
}
