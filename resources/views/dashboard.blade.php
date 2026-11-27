
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard TUTON HRIS
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg p-6">

                <h1 class="text-2xl font-bold text-gray-800">
                    Selamat datang, {{ auth()->user()->name }}
                </h1>

                <p class="mt-2 text-gray-500">
                    Sistem Informasi Absensi Karyawan CV TUTON
                </p>

                <p class="mt-4 text-sm">
                    Hak akses:
                    <strong>{{ strtoupper(auth()->user()->role) }}</strong>
                </p>

                @can('access-office')
                    <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                        Dashboard pengelolaan karyawan dan absensi.
                    </div>
                @endcan

                @can('access-payroll')
                    <a href="{{ route('office.payroll') }}"
                       class="inline-block mt-4 px-5 py-3 bg-blue-800 text-white rounded-lg">
                        Penggajian
                    </a>
                @endcan

                @can('access-employee')
                    <div class="mt-6 p-4 bg-green-50 rounded-lg">
                        Dashboard absensi pribadi karyawan.
                    </div>
                @endcan

            </div>

        </div>
    </div>
</x-app-layout>
