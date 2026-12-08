<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>To Do List</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,700|fraunces:600,700" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --ink: #1a2e28;
            --muted: #5c736a;
            --paper: #f3f7f4;
            --accent: #0f766e;
            --accent-dark: #0b5c56;
            --danger: #b42318;
            --line: #c8d9d2;
        }

        body {
            font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(ellipse 80% 50% at 10% -10%, #d7ebe4 0%, transparent 55%),
                radial-gradient(ellipse 60% 40% at 100% 0%, #e8f0e4 0%, transparent 50%),
                linear-gradient(180deg, #eef4f1 0%, var(--paper) 40%, #e7efe9 100%);
            min-height: 100vh;
        }

        .display {
            font-family: 'Fraunces', Georgia, serif;
        }

        .todo-row {
            transition: background-color 160ms ease, transform 160ms ease;
        }

        .todo-row:hover {
            background-color: rgba(15, 118, 110, 0.04);
        }

        .fade-in {
            animation: fade-up 420ms ease both;
        }

        @keyframes fade-up {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .check-pulse:checked + span {
            animation: check-pop 220ms ease;
        }

        @keyframes check-pop {
            0% { transform: scale(1); }
            50% { transform: scale(1.08); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body class="antialiased">
    <main class="mx-auto flex min-h-screen w-full max-w-xl flex-col justify-center px-5 py-12 sm:px-6">
        <header class="fade-in mb-8">
            <p class="mb-2 text-sm font-medium tracking-[0.18em] uppercase" style="color: var(--accent);">List</p>
            <h1 class="display text-4xl font-semibold tracking-tight sm:text-5xl">To Do List</h1>
            <p class="mt-3 max-w-md text-base leading-relaxed" style="color: var(--muted);">
                Add, complete, or delete today's tasks.
            </p>
        </header>

        @if (session('status'))
            <div class="fade-in mb-5 rounded-lg px-4 py-3 text-sm font-medium" style="background: #dcf5ee; color: var(--accent-dark);">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('todos.store') }}" class="fade-in mb-8 flex gap-3">
            @csrf
            <div class="min-w-0 flex-1">
                <label for="title" class="sr-only">New task</label>
                <input
                    id="title"
                    name="title"
                    type="text"
                    value="{{ old('title') }}"
                    placeholder="Write a new task..."
                    maxlength="255"
                    autofocus
                    class="w-full rounded-xl border bg-white/80 px-4 py-3 text-base outline-none transition focus:ring-2"
                    style="border-color: var(--line); --tw-ring-color: color-mix(in srgb, var(--accent) 35%, transparent);"
                >
                @error('title')
                    <p class="mt-2 text-sm" style="color: var(--danger);">{{ $message }}</p>
                @enderror
            </div>
            <button
                type="submit"
                class="shrink-0 rounded-xl px-5 py-3 text-sm font-semibold text-white transition hover:opacity-95 active:scale-[0.98]"
                style="background: var(--accent);"
            >
                Add
            </button>
        </form>

        <section class="fade-in overflow-hidden rounded-2xl border bg-white/70 backdrop-blur-sm" style="border-color: var(--line); animation-delay: 80ms;">
            @forelse ($todos as $todo)
                <article class="todo-row flex items-center gap-3 border-b px-4 py-3 last:border-b-0" style="border-color: var(--line);">
                    <form method="POST" action="{{ route('todos.update', $todo) }}" class="flex min-w-0 flex-1 items-center gap-3">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="flex min-w-0 flex-1 items-center gap-3 text-left" aria-label="Toggle completion">
                            <span
                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md border"
                                style="border-color: {{ $todo->is_completed ? 'var(--accent)' : 'var(--line)' }}; background: {{ $todo->is_completed ? 'var(--accent)' : 'transparent' }};"
                            >
                                @if ($todo->is_completed)
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="white" class="h-3.5 w-3.5">
                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                    </svg>
                                @endif
                            </span>
                            <span class="truncate text-base {{ $todo->is_completed ? 'line-through opacity-50' : '' }}">
                                {{ $todo->title }}
                            </span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('todos.destroy', $todo) }}">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium transition hover:bg-red-50"
                            style="color: var(--danger);"
                            aria-label="Delete task"
                        >
                            Delete
                        </button>
                    </form>
                </article>
            @empty
                <div class="px-6 py-14 text-center">
                    <p class="display text-xl font-semibold">No tasks yet</p>
                    <p class="mt-2 text-sm" style="color: var(--muted);">Add your first task using the field above.</p>
                </div>
            @endforelse
        </section>

        <p class="mt-6 text-center text-xs" style="color: var(--muted);">
            {{ $todos->where('is_completed', false)->count() }} open · {{ $todos->where('is_completed', true)->count() }} completed
        </p>
    </main>
</body>
</html>
