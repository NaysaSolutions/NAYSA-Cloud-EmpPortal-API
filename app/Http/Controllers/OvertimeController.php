<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OvertimeController extends Controller
{
  



// ** OT Approval Inquiry Current
public function getApprInq(Request $request) {

    $request->validate([
        'EMP_NO' => 'required|string',
    ]);

    $stat = $request->input('STAT');
    $employee_no = $request->input('EMP_NO');


    try {
        $results = DB::select(
            'EXEC sproc_PHP_EmpInq_Overtime @mode = ?, @stat = ?, @emp =?',
            ['ApprInq', $stat, $employee_no] 
        );

        return response()->json([
            'success' => true,
            'data' => $results,
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }


}





 // ** OT Approval Inquiry HIstory
public function getApprHistory(Request $request) {

    $request->validate([
        'EMP_NO' => 'required|string',
        'START_DATE' => 'required|date_format:Y-m-d',
        'END_DATE' => 'required|date_format:Y-m-d',
    ]);

    $employee_no = $request->input('EMP_NO');
    $start_date = $request->input('START_DATE');
    $end_date = $request->input('END_DATE');

    try {
        $results = DB::select(
            'EXEC sproc_PHP_EmpInq_Overtime @mode = ?, @startdate = ?, @enddate =?, @emp =?',
            ['ApprHistory', $start_date, $end_date, $employee_no] 
        );

        return response()->json([
            'success' => true,
            'data' => $results,
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }


}



// ** OT Application Inquiry Current
public function getAppInq(Request $request) {

    $request->validate([
        'EMP_NO' => 'required|string',
    ]);

    $stat = $request->input('STAT');
    $employee_no = $request->input('EMP_NO');


    try {
        $results = DB::select(
            'EXEC sproc_PHP_EmpInq_Overtime @mode = ?, @emp =?',
            ['AppInq', $employee_no] 
        );

        return response()->json([
            'success' => true,
            'data' => $results,
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }


}



 // ** OT Application Inquiry History
public function getAppHistory(Request $request) {

    $request->validate([
        'EMP_NO' => 'required|string',
        'START_DATE' => 'required|date_format:Y-m-d',
        'END_DATE' => 'required|date_format:Y-m-d',
    ]);

    $employee_no = $request->input('EMP_NO');
    $start_date = $request->input('START_DATE');
    $end_date = $request->input('END_DATE');

    try {
        $results = DB::select(
            'EXEC sproc_PHP_EmpInq_Overtime @mode = ?, @startdate = ?, @enddate =?, @emp =?',
            ['AppHistory', $start_date, $end_date, $employee_no] 
        );

        return response()->json([
            'success' => true,
            'data' => $results,
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }


}


public function upsert(Request $request)
    {
        try {
            $data = $request->json('json_data');
            $empNo = $data['empNo'] ?? null;
            $details = $data['detail'] ?? [];

            if (!$empNo || empty($details)) {
                return response()->json(['status' => 'error', 'message' => 'Invalid data provided'], 400);
            }

            $jsonParams = json_encode(['json_data' => $data]);
            
            DB::statement("EXEC sproc_PHP_EmpInq_Overtime @mode = 'upsert', @params = ?", [$jsonParams]);

            return response()->json(['status' => 'success', 'message' => 'Overtime application submitted successfully']);
        } catch (\Exception $e) {
            Log::error('Error in upsertLV: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'An error occurred while processing the request'], 500);
        }
    }




public function approval(Request $request)
// {
//     try {
//         $request->validate([
//             'json_data' => 'required|json',
//         ]);

//         $params = $request->get('json_data');

      

//         if (json_last_error() !== JSON_ERROR_NONE) {
//             return response()->json([
//                 'status' => 'error',
//                 'message' => 'Invalid JSON data provided.',
//             ], 400);
//         }


//         DB::statement('EXEC sproc_PHP_EmpInq_Overtime @params = :json_data, @mode = :mode', [
//             'json_data' => $params,
//             'mode' => 'approval'
//         ]);


//         return response()->json([
//             'status' => 'success',
//             'message' => 'Transaction saved successfully.',
//         ], 200);
//     } catch (\Exception $e) {
//         Log::error('Transaction save failed:', ['error' => $e->getMessage()]);

//         return response()->json([
//             'status' => 'error',
//             'message' => 'Failed to save transaction: ' . $e->getMessage(),
//         ], 500);
//     }
// }

{
    try {
        // Validate that json_data is a required string
        $request->validate([
            'json_data' => 'required|string',
        ]);

        // Decode the JSON string
        $jsonString = $request->input('json_data');
        $data = json_decode($jsonString, true);

        // Check if decoding was successful and contains 'json_data'
        if (json_last_error() !== JSON_ERROR_NONE || !isset($data['json_data'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid JSON data format.',
            ], 400);
        }

        // Convert json_data to a JSON string for SQL execution
        $jsonParams = json_encode($data['json_data']);

        // Log the formatted data for debugging
        Log::info('Approval request sent:', ['json_data' => $jsonParams]);

        // Execute the stored procedure
        DB::statement("EXEC sproc_PHP_EmpInq_Overtime @mode = 'Approval', @params = ?", [$jsonParams]);

        return response()->json([
            'status' => 'success',
            'message' => 'Leave approval processed successfully',
        ]);
    } catch (\Exception $e) {
        Log::error('Error in approval process:', ['error' => $e->getMessage()]);

        return response()->json([
            'status' => 'error',
            'message' => 'Failed to process approval: ' . $e->getMessage(),
        ], 500);
    }
}



public function cancel(Request $request)
{
    try {
        // accept from json body or form urlencoded just in case
        $payload = $request->input('json_data', $request->json('json_data'));

        $empNo   = $payload['empNo']   ?? null;
        $stamp = $payload['otStamp'] ?? null;
        $remarks = $payload['appRemarks'] ?? null;

        if (!$empNo || !$stamp) {
            return response()->json([
                'status'  => 'error',
                'message' => 'empNo and otStamp are required'
            ], 400);
        }

        $jsonParams = json_encode([
            'empNo'   => $empNo,
            'otStamp' => $stamp,
            'appRemarks' => $remarks,
        ], JSON_UNESCAPED_SLASHES);

        // EXEC sproc_PHP_EmpInq_Overtime @mode='Cancel', @params='{"empNo":"...","otStamp":"..."}'
        DB::statement("EXEC sproc_PHP_EmpInq_Overtime @mode = 'Cancel', @params = ?", [$jsonParams]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Overtime cancelled successfully'
        ]);
    } catch (\Throwable $e) {
        Log::error('Error in cancelOvertime: '.$e->getMessage());
        return response()->json([
            'status'  => 'error',
            'message' => 'An error occurred while processing the request'
        ], 500);
    }
}

    // Monitoring inquiry: consistent with LeaveMonitoring.
    public function getInquiry(Request $request)
    {
        return $this->monitoringInquiry($request, 'Inquiry');
    }

    public function getInquiryApprover(Request $request)
    {
        return $this->monitoringInquiry($request, 'Inquiry_Approver');
    }

    private function monitoringInquiry(Request $request, string $mode)
    {
        $validated = $request->validate([
            'EMP_NO' => 'required|string',
            'START_DATE' => 'required|date_format:Y-m-d',
            'END_DATE' => 'required|date_format:Y-m-d|after_or_equal:START_DATE',
            'STAT' => 'nullable|string',
        ]);

        try {
            $result = DB::select(
                'EXEC sproc_PHP_EmpInq_Overtime @mode = ?, @stat = ?, @emp = ?, @startdate = ?, @enddate = ?',
                [$mode, $validated['STAT'] ?? null, $validated['EMP_NO'],
                 $validated['START_DATE'], $validated['END_DATE']]
            );
            $json = $result[0]->result ?? '[]';
            $records = is_string($json) ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : $json;
            return response()->json(['success' => true, 'data' => is_array($records) ? $records : []]);
        } catch (\Throwable $e) {
            Log::error('Overtime monitoring inquiry failed', [
                'mode' => $mode, 'employee_no' => $validated['EMP_NO'], 'error' => $e->getMessage()
            ]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

};