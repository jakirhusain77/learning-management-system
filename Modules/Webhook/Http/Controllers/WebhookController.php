<?php

namespace Modules\Webhook\Http\Controllers;

use App\Http\Requests\StoreWebhookRequest as RequestsStoreWebhookRequest;
use AWS\CRT\HTTP\Request as HTTPRequest;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Request as FacadesRequest;
use Modules\Webhook\Entities\Webhook;
use Modules\Webhook\Http\Requests\StoreWebhookRequest;



class WebhookController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return view('webhook::index');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('webhook::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request)
    {
        $createdBy = auth()->user()->id;

        $data = array_merge($request->all(), [
            'created_by' => $createdBy,
        ]);

        $webhook = Webhook::create($data);

        return response()->json([
            'message' => 'Webhook created successfully',
            'webhook' => $webhook,
            201
            ]);
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        return view('webhook::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        return view('webhook::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        //
    }



    public function test(Request $request)
    {
        \Log::info('this is test webhook route ');
        \Log::info(['request' => $request->all()]);
        

        return response()->json([
            'message' => 'this is test webhook route '
        ], 200);

    }
}
