<x-layouts.admin>
    <x-slot name="title">{{ trans('settings.logs.title') }}</x-slot>

    <x-slot name="content">
        <div class="card">
            <div class="card-body p-4">
                {{-- Filters --}}
                <form method="GET" action="{{ route('settings.logs.index') }}" class="mb-4">
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="w-full sm:w-auto">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ trans('settings.logs.file') }}</label>
                            <select name="file" class="w-full sm:w-64 text-sm px-3 py-2 rounded-lg border border-light-gray bg-white focus:outline-none focus:ring-transparent focus:border-purple" onchange="this.form.submit()">
                                @foreach($logFiles as $file)
                                    <option value="{{ $file['name'] }}" {{ $selectedFile == $file['name'] ? 'selected' : '' }}>
                                        {{ $file['name'] }} ({{ $file['size'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="w-full sm:w-auto">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ trans('settings.logs.level') }}</label>
                            <select name="level" class="w-full sm:w-40 text-sm px-3 py-2 rounded-lg border border-light-gray bg-white focus:outline-none focus:ring-transparent focus:border-purple" onchange="this.form.submit()">
                                @foreach($levels as $lvl)
                                    <option value="{{ $lvl }}" {{ $level == $lvl ? 'selected' : '' }}>
                                        {{ ucfirst($lvl) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="w-full sm:w-auto flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">{{ trans('general.search') }}</label>
                            <input type="text" name="search" value="{{ $search }}" placeholder="{{ trans('general.search_placeholder') }}" class="w-full text-sm px-3 py-2 rounded-lg border border-light-gray bg-white focus:outline-none focus:ring-transparent focus:border-purple">
                        </div>

                        <div class="w-full sm:w-auto flex gap-2">
                            <button type="submit" class="px-4 py-2 bg-purple text-white rounded-lg hover:bg-purple-700 transition-colors">
                                {{ trans('general.filter') }}
                            </button>
                            
                            <a href="{{ route('settings.logs.download', ['file' => $selectedFile]) }}" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                                {{ trans('general.download') }}
                            </a>
                            
                            <a href="{{ route('settings.logs.clear', ['file' => $selectedFile]) }}" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors" onclick="return confirm('{{ trans('settings.logs.confirm_clear') }}')">
                                {{ trans('settings.logs.clear') }}
                            </a>
                        </div>
                    </div>
                </form>

                {{-- Log Entries --}}
                <div class="overflow-x-auto">
                    <table class="w-full table-auto">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-44">
                                    {{ trans('settings.logs.datetime') }}
                                </th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">
                                    {{ trans('settings.logs.level') }}
                                </th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    {{ trans('settings.logs.message') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($logEntries as $entry)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-2 text-sm text-gray-500 whitespace-nowrap">
                                        {{ $entry['datetime'] }}
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap">
                                        @php
                                            $levelColors = [
                                                'emergency' => 'bg-red-600 text-white',
                                                'alert' => 'bg-red-500 text-white',
                                                'critical' => 'bg-red-400 text-white',
                                                'error' => 'bg-red-300 text-red-900',
                                                'warning' => 'bg-yellow-300 text-yellow-900',
                                                'notice' => 'bg-blue-300 text-blue-900',
                                                'info' => 'bg-green-300 text-green-900',
                                                'debug' => 'bg-gray-300 text-gray-900',
                                            ];
                                            $color = $levelColors[$entry['level']] ?? 'bg-gray-300 text-gray-900';
                                        @endphp
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $color }}">
                                            {{ strtoupper($entry['level']) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-900">
                                        <pre class="whitespace-pre-wrap break-words text-xs font-mono bg-gray-50 p-2 rounded max-h-40 overflow-auto">{{ $entry['message'] }}</pre>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                        {{ trans('settings.logs.no_entries') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-slot>
</x-layouts.admin>

