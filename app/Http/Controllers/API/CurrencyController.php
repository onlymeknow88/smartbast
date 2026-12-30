<?php

namespace App\Http\Controllers\API;

use App\Models\Currency;
use Illuminate\Http\Request;
use App\Helpers\ResponseFormatter;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\CurrencyResource;
use Illuminate\Support\Facades\Validator;

class CurrencyController extends Controller
{
    public function index(Request $request)
    {

        $auth = auth('api')->user();
        $data = Currency::query();

        if ($request->search) {
            $data->where('Currency', 'like', '%' . $request->search . '%');
        }

        if ($request->filter && $request->direction) {
            $data->orderBy($request->filter, $request->direction);
        }
        $paginatedData = $data->paginate($request->load ?? 10);

        return ResponseFormatter::success(
            $paginatedData,
            'Berhasil mengambil data',
            CurrencyResource::class
        );
    }

    public function store(Request $request)
    {
        try{
            $validator = Validator::make($request->all(), [
                // Validate main project fields
                'Currency' => 'required|string',
                'CursExchange' => 'required|string',
                'Value' => 'required',
                'Datex' => 'required',
            ]);

            // Check for validation errors
            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors()
                ], 422);
            }

            $data = $request->all();

            $data['CreatedBy'] = auth('api')->user()->name;
            $data['UpdatedBy'] = auth('api')->user()->name;

            $currency = Currency::create($data);

            return ResponseFormatter::success($currency, 'Data berhasil ditambahkan');

        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }
    public function update(Request $request, $id)
    {
        try{
            $validator = Validator::make($request->all(), [
                // Validate main project fields
                'Currency' => 'required|string',
                'Value' => 'required',
                'Datex' => 'required',
            ]);

            // Check for validation errors
            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation error',
                    'data' => $validator->errors()
                ], 422);
            }

            $data = $request->all();
            $data['CreatedBy'] = auth('api')->user()->name;
            $data['UpdatedBy'] = auth('api')->user()->name;

            $currency = Currency::find($id);

            $currency->update($data);

            return ResponseFormatter::success($currency, 'Data berhasil ditambahkan');

        } catch (\Exception $e) {
            return ResponseFormatter::error($e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $currency = Currency::find($id);
            if (!$currency) {
                return ResponseFormatter::error(null, 'Currency not found', 404);
            }

            // Begin a transaction
            DB::beginTransaction();

            // Delete the project
            $currency->delete();

            // Commit the transaction
            DB::commit();
            return ResponseFormatter::success($currency, 'Data berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseFormatter::error($e->getMessage());
        }
    }
}
