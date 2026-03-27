<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;

class ApiLogger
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

		$data = [
			'ip' => trim($ip),
			'method' => trim($request->method()),
			'url' => trim($request->path()),
			'status' => $response->status(),
			'user_agent' => $request->userAgent(),
		];

		// Group by IP, Method, and URL (ignore Status if it changes? maybe better to keep status)
		$log = DB::connection('mysql3')->table('gc_api_logs')
			->where('ip', $data['ip'])
			->where('method', $data['method'])
			->where('url', $data['url'])
			->where('status', $data['status'])
			->first();

		if ($log) {
			DB::connection('mysql3')->table('gc_api_logs')
				->where('id', $log->id)
				->update([
					'hits' => ($log->hits ?? 1) + 1,
					'updated_at' => now(),
					'user_agent' => $data['user_agent'] // Update UA just in case
				]);
		} else {
			$data['hits'] = 1;
			$data['created_at'] = now();
			$data['updated_at'] = now();
			DB::connection('mysql3')->table('gc_api_logs')->insert($data);
		}

		return $response;

	}

}