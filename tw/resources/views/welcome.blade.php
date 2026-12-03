@extends('layouts.guest')

@section('title', 'Main Page')

@section('content')
<div class="text-1xl sm:text-2xl md:text-3xl lg:text-4xl w-full rounded-lg p-2 flex flex-col items-center space-y-6 mt-12">
    <h1 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-bold dark:text-[#000000]">Welcome to Tactical Waifu character creation!</h1>
</div>
<div class="text-base sm:text-base md:text-xl lg:text-2xl max-w-4xl w-full mx-auto rounded-lg p-2 flex flex-col items-center lg:justify-center space-y-6 mt-12">
    <p>This is for creating your own <a href="https://www.drivethrurpg.com/en/product/157352/tactical-waifu" class="underline text-pink-700 hover:text-white">Tactical Waifu</a> character for the roleplaying game. <br>
        You can create character, find character and read background material.</p>
</div>
<div class="text-lg sm:text-xl md:text-2xl lg:text-3xl w-full rounded-lg p-2 flex flex-row items-center justify-center space-x-6 mt-12">
    <a href="/new" class="dark:bg-pink-600 dark:hover:bg-pink-400 font-bold dark:text-[#000000] border hover:border-pink-600 hover:text-white rounded-lg leading-normal px-4 py-2">Create</a>
    <button id="findButton" class="dark:bg-pink-600 dark:hover:bg-pink-400 font-bold dark:text-[#000000] border hover:border-pink-600 hover:text-white rounded-lg leading-normal px-4 py-2">Find</button>
    <a href="/deretypes" class="dark:bg-pink-600 dark:hover:bg-pink-400 font-bold dark:text-[#000000] border hover:border-pink-600 hover:text-white rounded-lg leading-normal px-4 py-2">Background</a>
</div>
<div id="finder" class="{{ session('error') || $errors->any() ? '' : 'hidden' }} mt-6 max-w-md mx-auto p-6 bg-pink-100 dark:bg-pink-600 rounded-lg shadow-lg">
    <form id="findForm" action="{{ route('character.find') }}" method="POST" class="flex flex-col space-y-4">
        @csrf

        <p id="errorMsg" role="alert"
            class="p-2 rounded bg-red-100 text-red-800 border border-red-400 font-bold {{ session('error') ? '' : 'hidden' }}">
            {{ session('error') ?? '' }}
        </p>

        <input type="text" id="uuid" name="uuid" placeholder="Enter Character ID" required
            value="{{ old('uuid') }}"
            class="p-2 rounded border border-pink-300 dark:border-pink-700 bg-pink-200">
        <x-input-error :messages="$errors->get('uuid')" class="mt-1" />

        <input type="password" id="password" name="password" placeholder="Enter Password (optional)"
            class="p-2 rounded border border-pink-300 dark:border-pink-700 bg-pink-200">

        <button type="submit" id="findSubmit"
            class="bg-pink-700 dark:hover:bg-pink-200 text-white font-bold py-2 px-2 rounded hover:bg-pink-200 disabled:opacity-50 disabled:cursor-not-allowed">
            Find Character
        </button>
    </form>
</div>

<script>
    const form = document.getElementById('findForm');
    const uuidInput = document.getElementById('uuid');
    const passwordInput = document.getElementById('password');
    const errorMsg = document.getElementById('errorMsg');
    const findButton = document.getElementById('findButton');
    const finderDiv = document.getElementById('finder');
    const submitButton = document.getElementById('findSubmit');
    const submitLabel = submitButton.textContent.trim();
    let countdownTimer = null;

    findButton.addEventListener('click', () => {
        finderDiv.classList.toggle('hidden');
    });

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const uuid = uuidInput.value.trim();

        if (!uuid) {
            errorMsg.textContent = 'Please enter a Character ID.';
            errorMsg.classList.remove('hidden');
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Searching…';

        fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                },
            })
            .then(async (response) => {
                const data = await response.json().catch(() => ({}));

                if (response.ok && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }

                if (response.status === 419) {
                    showError('Your session expired. Please reload the page.');
                    return;
                }

                if (response.status === 429) {
                    const seconds = parseInt(response.headers.get('Retry-After'), 10);

                    if (seconds > 0) {
                        startCountdown(seconds);
                    } else {
                        showError('Too many attempts. Please wait a minute and try again.');
                    }
                    return;
                }

                const message =
                    data.error ??
                    (data.errors ? Object.values(data.errors).flat()[0] : null) ??
                    'Something went wrong. Please try again.';

                showError(message);
            })
            .catch(() => showError('Network error. Please try again.'))
            .finally(() => {
                submitButton.textContent = submitLabel;
                if (!countdownTimer) {
                    submitButton.disabled = false;
                }
            });
    });

    function showError(message) {
        errorMsg.textContent = message;
        errorMsg.classList.remove('hidden');
    }

    function startCountdown(seconds) {
        clearInterval(countdownTimer);

        const endsAt = Date.now() + seconds * 1000;
        submitButton.disabled = true;

        const tick = () => {
            const remaining = Math.ceil((endsAt - Date.now()) / 1000);

            if (remaining <= 0) {
                clearInterval(countdownTimer);
                countdownTimer = null;
                submitButton.disabled = false;
                errorMsg.classList.add('hidden');
                return;
            }

            showError(`Too many attempts. Please try again in ${remaining} second${remaining === 1 ? '' : 's'}.`);
        };

        tick();
        countdownTimer = setInterval(tick, 1000);
    }
</script>
@endsection