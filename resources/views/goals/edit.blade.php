<x-app-layout>
    <x-slot name="title">Ubah Tujuan</x-slot>

    <div class="mb-4">
        <a href="{{ route('goals.show', $goal->id) }}" class="inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-700 hover:text-slate-900">
            Kembali
        </a>
    </div>

    <section x-data="{ saving: false }" class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-8">
        <h1 class="text-xl font-bold tracking-tight text-slate-900">Ubah Tujuan</h1>

        <form @submit.prevent="saving = true; setTimeout(() => { saving = false; $dispatch('mock-toast', { message: 'Perubahan disimpan (pratinjau UI Tahap 2).' }); }, 500)"
              class="mt-6 space-y-6">
            @csrf

            @include('goals._form', ['goal' => $goal])

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('goals.show', $goal->id) }}"
                   class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                    Batal
                </a>
                <x-primary-button ::disabled="saving">
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan'"></span>
                </x-primary-button>
            </div>
        </form>
    </section>
</x-app-layout>
