<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class OfficialBusinessController extends Controller
{
    

// ** OB Approval Inquiry Current
public function getApprInq(Request $request) {

    $request->validate([
        'EMP_NO' => 'required|string',
    ]);

    $stat = $request->input('STAT');
    $employee_no = $request->input('EMP_NO');


    try {
        $results = DB::select(
            'EXEC sproc_PHP_EmpInq_OfficialBusiness @mode = ?, @stat = ?, @emp =?',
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





 // ** OB Approval Inquiry HIstory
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
            'EXEC sproc_PHP_EmpInq_OfficialBusiness @mode = ?, @startdate = ?, @enddate =?, @emp =?',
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



// ** OB Application Inquiry Current
public function getAppInq(Request $request) {

    $request->validate([
        'EMP_NO' => 'required|string',
    ]);

    $stat = $request->input('STAT');
    $employee_no = $request->input('EMP_NO');


    try {
        $results = DB::select(
            'EXEC sproc_PHP_EmpInq_OfficialBusiness @mode = ?, @emp =?',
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











 // ** OB Application Inquiry History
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
            'EXEC sproc_PHP_EmpInq_OfficialBusiness @mode = ?, @startdate = ?, @enddate =?, @emp =?',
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




// Keep disabled until explicitly enabled in PAYPARM.
private function obAttachmentEnabled(): bool
{
    try {
        return DB::table('PAYPARM')->where('OB_ATTACHMENT_ENABLED', 1)->exists();
    } catch (\Throwable $e) {
        Log::warning('OB attachment feature switch unavailable.', ['message' => $e->getMessage()]);
        return false;
    }
}

public function attachmentSettings(Request $request)
{
    return response()->json([
        'success' => true,
        'attachmentEnabled' => $this->obAttachmentEnabled(),
    ])->header('Cache-Control', 'no-store, private');
}

public function upsert(Request $request)
{
    $savedAttachment = null;
    try {
        // Accept both the existing JSON payload and new multipart FormData payload.
        $data = $request->input('json_data');
        if (is_string($data)) {
            $data = json_decode($data, true);
        }
        if (!is_array($data) || !is_string($data['empNo'] ?? null)
            || empty($data['empNo']) || empty($data['detail']) || !is_array($data['detail'])) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Official Business application data.'], 422);
        }

        $attachmentEnabled = $this->obAttachmentEnabled();
        if ($request->hasFile('attachment') && !$attachmentEnabled) {
            return response()->json(['status' => 'error', 'message' => 'Official Business attachments are disabled.'], 422);
        }

        // The client sends one OB detail per attachment; don't attach a file ambiguously.
        if ($request->hasFile('attachment')) {
            $validator = Validator::make($request->all(), [
                'attachment' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid attachment. Allowed: PDF, image, Word, Excel (maximum 10 MB).',
                    'errors' => $validator->errors(),
                ], 422);
            }
            if (count($data['detail']) !== 1 || !is_array($data['detail'][0])) {
                return response()->json(['status' => 'error', 'message' => 'An attachment must belong to exactly one OB request.'], 422);
            }

            $empNo = (string) $data['empNo'];
            $safeEmpNo = preg_replace('/[^A-Za-z0-9_-]/', '_', $empNo);
            $file = $request->file('attachment');
            $extension = strtolower($file->extension() ?: 'bin');
            $relativeDir = 'ob_attachments/'.$safeEmpNo;
            $directory = public_path('images/'.$relativeDir);
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new \RuntimeException('Unable to create Official Business attachment directory.');
            }
            $name = (string) Str::uuid().'.'.$extension;
            $file->move($directory, $name);
            $savedAttachment = $directory.DIRECTORY_SEPARATOR.$name;
            $path = $relativeDir.'/'.$name;
            $data['detail'][0]['attachment_path'] = $path;
            $data['detail'][0]['attachment'] = $path;
        }

        // Remove client supplied paths: the server is authoritative about attachment files.
        if (!$request->hasFile('attachment')) {
            foreach ($data['detail'] as &$detail) {
                if (is_array($detail)) {
                    unset($detail['attachment'], $detail['attachment_path']);
                }
            }
            unset($detail);
        }

        $jsonParams = json_encode(['json_data' => $data], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        DB::statement("EXEC sproc_PHP_EmpInq_OfficialBusiness @mode = 'upsert', @params = ?", [$jsonParams]);

        return response()->json([
            'status' => 'success',
            'message' => 'Official Business application submitted successfully',
            'attachment' => $data['detail'][0]['attachment_path'] ?? null,
        ]);
    } catch (\Throwable $e) {
        if ($savedAttachment !== null && is_file($savedAttachment)) {
            @unlink($savedAttachment);
        }
        Log::error('Error in upsertOB: '.$e->getMessage());
        return response()->json(['status' => 'error', 'message' => 'Failed to submit Official Business application.'], 500);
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


//         DB::statement('EXEC sproc_PHP_EmpInq_OfficialBusiness @params = :json_data, @mode = :mode', [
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
        DB::statement("EXEC sproc_PHP_EmpInq_OfficialBusiness @mode = 'Approval', @params = ?", [$jsonParams]);

        return response()->json([
            'status' => 'success',
            'message' => 'Official Business approval processed successfully',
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
        $stamp   = $payload['obStamp'] ?? null;
        $remarks = $payload['appRemarks'] ?? null;

        if (!$empNo || !$stamp) {
            return response()->json([
                'status'  => 'error',
                'message' => 'empNo and Stamp are required'
            ], 400);
        }

        $jsonParams = json_encode([
            'empNo'   => $empNo,
            'obStamp' => $stamp,
            'appRemarks' => $remarks,
        ], JSON_UNESCAPED_SLASHES);

        // EXEC sproc_PHP_EmpInq_Overtime @mode='Cancel', @params='{"empNo":"...","otStamp":"..."}'
        DB::statement("EXEC sproc_PHP_EmpInq_OfficialBusiness @mode = 'Cancel', @params = ?", [$jsonParams]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Official Business cancelled successfully'
        ]);
    } catch (\Throwable $e) {
        Log::error('Error in cancelOfficialBusiness: '.$e->getMessage());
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
                'EXEC sproc_PHP_EmpInq_OfficialBusiness @mode = ?, @stat = ?, @emp = ?, @startdate = ?, @enddate = ?',
                [$mode, $validated['STAT'] ?? null, $validated['EMP_NO'],
                 $validated['START_DATE'], $validated['END_DATE']]
            );
            $json = $result[0]->result ?? '[]';
            $records = is_string($json) ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : $json;
            return response()->json(['success' => true, 'data' => is_array($records) ? $records : []]);
        } catch (\Throwable $e) {
            Log::error('OfficialBusiness monitoring inquiry failed', [
                'mode' => $mode, 'employee_no' => $validated['EMP_NO'], 'error' => $e->getMessage()
            ]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

};
