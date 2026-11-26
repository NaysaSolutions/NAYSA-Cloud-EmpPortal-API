<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Models\User; // Ensure you're using UsersDB model
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // Validate the 'apiSecret' field in the request
        $validator = Validator::make($request->all(), [
            'apiSecret' => 'required',
        ]);

        // Return validation errors if any
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        // Get the provided secret key and compare with the stored secret key
        $providedKey = $request->input('apiSecret');
        $storedKey = env('SECRET_KEY'); // Make sure this matches your .env setup

        if ($providedKey === $storedKey) {
            return response()->json([
                'message' => 'Authentication successful',
            ], 200);
        } else {
            return response()->json(['error' => 'Invalid secret key'], 401);
        }
    }

    public function register(Request $request)
    {
        // Validate request
        $request->validate([
            'userId' => 'required|string|max:10|unique:users,userId',
            'username' => 'required|string|unique:users,username|max:255',
            'email' => 'required|string|email|unique:users,email|max:255',
            'password' => 'required|string|min:8',
        ]);

        // Set the connection dynamically for the UsersDB model
        $user = User::on('API')->create([
            'userId' => $request->userId,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'message' => 'User registered successfully!',
            'user' => [
                'id' => $user->id,
                'userId' => $user->userId,
                'username' => $user->username,
                'email' => $user->email,
            ],
        ], 201);
    }

    public function loginDB(Request $request)
    {
        $request->validate([
            'userId' => 'required|string',
            'password' => 'required',
        ]);

        $user = User::on(env('DB_CONNECTION'))
            ->where('userId', $request->userId)
            ->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User does not exist.',
            ], 404);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $employee = DB::table('paymast')
            ->select(
                'empno',
                // 'emp_name',
                DB::raw("concat(firstn,' ',lastn) as emp_name"),
                DB::raw("ISNULL(hr_flag, 'N') as hr_flag"),
                DB::raw("ISNULL(mgr_flag, 'N') as mgr_flag"),
                DB::raw("ISNULL(sup_flag, 'N') as sup_flag"),
                DB::raw("ISNULL(approver, 0) as approver"),
                DB::raw("ISNULL(PORTAL_DTR, 'N') as portalDTR"),
                DB::raw("ISNULL(PORTAL_DTRCONFIRM, 'N') as portalDTRConfirm"),
                DB::raw("ISNULL(PORTAL_TK, 'N') as portalTK"),
                DB::raw("ISNULL(PORTAL_LV, 'N') as portalLV"),
                DB::raw("ISNULL(PORTAL_OB, 'N') as portalOB"),
                DB::raw("ISNULL(PORTAL_OT, 'N') as portalOT"),
                DB::raw("ISNULL(PORTAL_OFFSET, 'N') as portalOffSet")
            )
            ->where('empno', $user->userId)
            ->first();

        return response()->json([
            'status' => 'success',
            'success' => true,
            'message' => 'Login successful.',
            'user' => [
                'id' => $user->id,
                'userId' => $user->userId,
                'userid' => $user->userId,
                'empno' => $employee->empno ?? $user->userId,
                'EMP_NO' => $employee->empno ?? $user->userId,
                'username' => $user->username,
                'email' => $user->email,
                'empName' => $employee->emp_name ?? $user->username,
                'hr_flag' => $employee->hr_flag ?? 'N',
                'mgr_flag' => $employee->mgr_flag ?? 'N',
                'sup_flag' => $employee->sup_flag ?? 'N',
                'hrFlag' => $employee->hr_flag ?? 'N',
                'mgrFlag' => $employee->mgr_flag ?? 'N',
                'supFlag' => $employee->sup_flag ?? 'N',
                'approver' => $employee->approver ?? 0,
                'portalDTR' => $employee->portalDTR ?? 'N',
                'portalDTRConfirm' => $employee->portalDTRConfirm ?? 'N',
                'portalTK' => $employee->portalTK ?? 'N',
                'portalLV' => $employee->portalLV ?? 'N',
                'portalOB' => $employee->portalOB ?? 'N',
                'portalOT' => $employee->portalOT ?? 'N',
                'portalOffSet' => $employee->portalOffSet ?? 'N',
            ],
        ]);
    }

    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'empNo' => 'required|string|max:50',
        ]);

        $empNo = trim($validated['empNo']);
        $user = User::where('EMPNO', $empNo)->first();

        // Do not reveal whether an employee number exists or has an email.
        $genericResponse = [
            'status' => 'success',
            'message' => 'If this employee has a registered recovery email, a temporary password will be sent.',
        ];

        if (!$user) {
            return response()->json($genericResponse);
        }

        $email = trim((string) ($user->EMAIL_ADD ?? $user->email_add ?? ''));
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::warning('Password recovery: no valid registered email', ['empno' => $empNo]);
            return response()->json($genericResponse);
        }

        $temporaryPassword = strtoupper(Str::random(8));
        $previousHash = $user->ASKAPP_PW;

        // Existing temporary-password workflow (not an expiring token).
        // Retain previous password when the email transport fails.
        try {
            $user->ASKAPP_PW = Hash::make($temporaryPassword);
            $user->save();

            Mail::raw(
                "Good day,\n\n" .
                "A temporary password for your NAYSA Employee Portal account was requested.\n\n" .
                "Employee No.: {$empNo}\n" .
                "Temporary Password: {$temporaryPassword}\n\n" .
                "Open the Reset Password page and create a new permanent password.\n" .
                "If you did not request this, please contact your administrator immediately.\n\n" .
                "Thank you,\nNAYSA Online Notification",
                function ($message) use ($email) {
                    $message->to($email)
                        ->subject('NAYSA Employee Portal - Temporary Password');
                }
            );
        } catch (\Throwable $e) {
            // Best-effort rollback; for robust recovery use a separate token table.
            try {
                $user->ASKAPP_PW = $previousHash;
                $user->save();
            } catch (\Throwable $rollbackError) {
                Log::error('Password recovery: unable to restore previous hash', [
                    'empno' => $empNo,
                    'error' => $rollbackError->getMessage(),
                ]);
            }
            Log::error('Password recovery email failure', [
                'empno' => $empNo,
                'error' => $e->getMessage(),
            ]);
            return response()->json(['status' => 'error', 'message' => 'Unable to process password recovery at this time. Please contact support.'], 500);
        }

        return response()->json($genericResponse);
    }

    public function updateTempPassword(Request $request)
    {
        $validated = $request->validate([
            'empNo' => 'required|string|max:50',
            'temp_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('EMPNO', trim($validated['empNo']))->first();
        $hash = $user ? trim((string) $user->ASKAPP_PW) : '';

        if (!$user || !$hash || !Hash::check($validated['temp_password'], $hash)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid employee number or temporary password.',
            ], 422);
        }

        $user->ASKAPP_PW = Hash::make($validated['new_password']);
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Password successfully updated.',
        ]);
    }

    // Kept for compatibility in case an existing route still points here.
    public function resetPassword(Request $request)
    {
        return $this->updateTempPassword($request);
    }


    public function me(Request $request)
    {
        $userId = $request->input('userId')
            ?? $request->input('userid')
            ?? $request->input('empno')
            ?? $request->query('userId')
            ?? $request->query('userid')
            ?? $request->query('empno');

        if (!$userId) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'User ID is required.',
            ], 422);
        }

        $user = User::on(env('DB_CONNECTION'))
            ->where('userId', $userId)
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'User not found.',
            ], 404);
        }

        $employee = DB::table('paymast')
            ->select(
                'empno',
                // 'emp_name',
                DB::raw("concat(firstn,' ',lastn) as emp_name"),
                DB::raw("ISNULL(hr_flag, 'N') as hr_flag"),
                DB::raw("ISNULL(mgr_flag, 'N') as mgr_flag"),
                DB::raw("ISNULL(sup_flag, 'N') as sup_flag"),
                DB::raw("ISNULL(approver, 0) as approver"),
                DB::raw("ISNULL(PORTAL_DTR, 'N') as portalDTR"),
                DB::raw("ISNULL(PORTAL_DTRCONFIRM, 'N') as portalDTRConfirm"),
                DB::raw("ISNULL(PORTAL_TK, 'N') as portalTK"),
                DB::raw("ISNULL(PORTAL_LV, 'N') as portalLV"),
                DB::raw("ISNULL(PORTAL_OB, 'N') as portalOB"),
                DB::raw("ISNULL(PORTAL_OT, 'N') as portalOT"),
                DB::raw("ISNULL(PORTAL_OFFSET, 'N') as portalOffSet")
            )
            ->where('empno', $user->userId)
            ->first();

        return response()->json([
            'success' => true,
            'status' => 'success',
            'user' => [
                'id' => $user->id,
                'userId' => $user->userId,
                'userid' => $user->userId,
                'empno' => $employee->empno ?? $user->userId,
                'EMP_NO' => $employee->empno ?? $user->userId,
                'username' => $user->username,
                'email' => $user->email,
                'empName' => $employee->emp_name ?? $user->username,
                'mgr_flag' => $employee->mgr_flag ?? 'N',
                'sup_flag' => $employee->sup_flag ?? 'N',
                'hr_flag' => $employee->hr_flag ?? 'N',
                'mgrFlag' => $employee->mgr_flag ?? 'N',
                'supFlag' => $employee->sup_flag ?? 'N',
                'hrFlag' => $employee->hr_flag ?? 'N',
                'approver' => $employee->approver ?? 0,
                'portalDTR' => $employee->portalDTR ?? 'N',
                'portalDTRConfirm' => $employee->portalDTRConfirm ?? 'N',
                'portalTK' => $employee->portalTK ?? 'N',
                'portalLV' => $employee->portalLV ?? 'N',
                'portalOB' => $employee->portalOB ?? 'N',
                'portalOT' => $employee->portalOT ?? 'N',
                'portalOffSet' => $employee->portalOffSet ?? 'N',
            ],
        ]);
    }


    public function getCompanyName()
    {
        try {
            $record = DB::selectOne("
            SELECT TOP 1
                LTRIM(RTRIM(ISNULL(company, ''))) AS company
            FROM payparm
            WHERE ISNULL(LTRIM(RTRIM(company)), '') <> ''
        ");

            return response()->json([
                'status' => 'success',
                'companyName' => $record->company ?? 'Employee Portal',
            ]);
        } catch (\Throwable $e) {
            Log::error('Unable to load company name', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'companyName' => 'Employee Portal',
                'message' => 'Unable to load company information.',
            ], 500);
        }
    }
}
