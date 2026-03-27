<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;

class ApiMonitor
{

	public function handle($request, Closure $next)
	{

		$ip = $request->ip();

		$blocked = DB::connection('mysql3')->table('gc_block_ips')
		->where('ip',$ip)
		->exists();

		if($blocked){
		abort(403,'IP Blocked');
		}

		$response = $next($request);

		DB::connection('mysql3')->table('gc_api_logs')->insert([

		'ip'=>$ip,
		'method'=>$request->method(),
		'url'=>$request->path(),
		'status'=>$response->status(),
		'user_agent'=>$request->userAgent(),
		'created_at'=>now()

		]);

		return $response;

	}

}