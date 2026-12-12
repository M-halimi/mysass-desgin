<x-layouts::auth :title="__('Email verification')">
    <div class="mt-4 flex flex-col gap-6">
        <flux:text class="text-center">
            @if (app()->environment('local'))
                <span data-i18n="localVerificationNotice">Local development does not send email. Use the button below to verify your signed-in account.</span>
            @else
                {{ __('Please verify your email address by clicking on the link we just emailed to you.') }}
            @endif
        </flux:text>

        @if (session('status') == 'verification-link-sent')
            <flux:text class="text-center font-medium !dark:text-green-400 !text-green-600">
                {{ __('A new verification link has been sent to the email address you provided during registration.') }}
            </flux:text>
        @endif

        @if (app()->environment('local'))
            @php
                $localVerificationUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'verification.verify',
                    now()->addMinutes(config('auth.verification.expire', 60)),
                    [
                        'id' => auth()->id(),
                        'hash' => sha1(auth()->user()->getEmailForVerification()),
                    ],
                );
            @endphp

            <a
                class="ui-button ui-button--primary ui-button--lg self-center"
                href="{{ $localVerificationUrl }}"
                data-i18n="verifyAccountLocally"
            >Verify this account locally</a>
        @endif

        <div class="flex flex-col items-center justify-between space-y-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <flux:button type="submit" variant="primary" class="w-full">
                    {{ __('Resend verification email') }}
                </flux:button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button variant="ghost" type="submit" class="text-sm cursor-pointer" data-test="logout-button">
                    {{ __('Log out') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
