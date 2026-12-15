<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Citizen;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CustomRegisteredUserController extends Controller
{
    /**
     * Generate a fresh math captcha challenge in session.
     */
    private function generateCaptcha(): string
    {
        $a = random_int(2, 15);
        $b = random_int(1, 9);
        $ops = ['+', '-'];
        $op = $ops[array_rand($ops)];

        if ($op === '-' && $b > $a) {
            [$a, $b] = [$b, $a];
        }

        $answer = $op === '+' ? ($a + $b) : ($a - $b);
        $question = "{$a} {$op} {$b} = ?";

        session([
            'register_captcha_question' => $question,
            'register_captcha_answer' => (string) $answer,
        ]);

        return $question;
    }

    /**
     * Show the registration page.
     */
    public function create()
    {
        $captchaQuestion = $this->generateCaptcha();

        return view('auth.register', compact('captchaQuestion'));
    }

    /**
     * Refresh the captcha challenge via AJAX.
     */
    public function refreshCaptcha()
    {
        return response()->json([
            'question' => $this->generateCaptcha(),
        ]);
    }

    /**
     * Handle registration form submission.
     */
    public function store(Request $request)
    {
        // Honeypot check against automated bots
        if ($request->filled('website')) {
            abort(422, 'Invalid submission.');
        }

        // Normalize masked inputs before validation
        $normalizedCnic = preg_replace('/\D/', '', (string) $request->input('cnic'));
        $normalizedPhone = preg_replace('/\D/', '', (string) $request->input('phone'));
        $normalizedEmail = strtolower(trim((string) $request->input('email')));

        $request->merge([
            'cnic' => $normalizedCnic,
            'phone' => $normalizedPhone,
            'email' => $normalizedEmail,
        ]);

        $expectedCaptcha = (string) session('register_captcha_answer', '');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120', "regex:/^[a-zA-Z\s.'-]+$/"],
            'father_name' => ['required', 'string', 'min:3', 'max:120', "regex:/^[a-zA-Z\s.'-]+$/"],
            'gender' => ['required', 'in:male,female,other'],
            'cnic' => ['required', 'digits:13', 'unique:users,cnic'],
            'phone' => ['required', 'regex:/^03[0-9]{9}$/'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'captcha' => [
                'required',
                'numeric',
                function ($attribute, $value, $fail) use ($expectedCaptcha) {
                    if ($expectedCaptcha === '' || trim((string) $value) !== $expectedCaptcha) {
                        $fail('The security captcha answer is incorrect. Please try again.');
                    }
                },
            ],
            'terms' => ['accepted'],
        ], [
            'name.regex' => 'Full name may only contain letters and spaces.',
            'father_name.regex' => 'Father name may only contain letters and spaces.',
            'cnic.digits' => 'CNIC must be exactly 13 digits (e.g., 33100-1234567-1).',
            'cnic.unique' => 'An account with this CNIC is already registered.',
            'phone.regex' => 'Phone must be a valid 11-digit Pakistani mobile number (e.g., 0300-1234567).',
            'terms.accepted' => 'You must agree to the terms and conditions to register.',
        ]);

        // Clear used captcha
        session()->forget(['register_captcha_question', 'register_captcha_answer']);

        $formattedName = Str::title(trim($validated['name']));
        $formattedFatherName = Str::title(trim($validated['father_name']));

        // Create user with unverified email
        $user = User::create([
            'name' => $formattedName,
            'cnic' => $validated['cnic'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_department_user' => false,
        ]);

        // Link existing shadow Citizen record (if created earlier at a Medical Center) or create a new one
        $citizen = Citizen::where('cnic', $validated['cnic'])->first();

        if ($citizen) {
            $citizen->update([
                'user_id' => $user->id,
                'email' => $validated['email'],
                'phone' => $validated['phone'],
            ]);
        } else {
            Citizen::create([
                'user_id' => $user->id,
                'full_name' => $formattedName,
                'father_name' => $formattedFatherName,
                'gender' => $validated['gender'],
                'cnic' => $validated['cnic'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'role_id' => \Spatie\Permission\Models\Role::where('name', 'citizen')->value('id'),
            ]);
        }

        // Assign default citizen role
        $user->assignRole('citizen');

        // Fire Registered event (dispatches email verification notification once)
        event(new Registered($user));

        // Log in the user (access to /dashboard and /profile remains blocked until email is verified)
        Auth::login($user);

        return redirect()
            ->route('verification.notice')
            ->with('registered_email', $user->email);
    }
}
