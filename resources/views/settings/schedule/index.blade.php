<x-layouts.admin>
    <x-slot name="title">{{ trans('settings.scheduled_tasks.title') }}</x-slot>

    <x-slot name="content">
        <x-index.container>
            <x-index.search search-string="App\Models\Common\Company" />

            <x-table>
                <x-table.thead>
                    <x-table.tr>
                        <x-table.th class="w-4/12">
                            {{ trans('settings.scheduled_tasks.command') }}
                        </x-table.th>

                        <x-table.th class="w-2/12">
                            {{ trans('settings.scheduled_tasks.schedule') }}
                        </x-table.th>

                        <x-table.th class="w-3/12">
                            {{ trans('settings.scheduled_tasks.next_run') }}
                        </x-table.th>

                        <x-table.th class="w-2/12">
                            {{ trans('settings.scheduled_tasks.timezone') }}
                        </x-table.th>

                        <x-table.th class="w-1/12">
                            {{ trans('settings.scheduled_tasks.options') }}
                        </x-table.th>
                    </x-table.tr>
                </x-table.thead>

                <x-table.tbody>
                    @forelse($events as $event)
                        <x-table.tr>
                            <x-table.td class="w-4/12">
                                <code class="text-sm bg-gray-100 px-2 py-1 rounded">{{ $event['command'] }}</code>
                            </x-table.td>

                            <x-table.td class="w-2/12">
                                <code class="text-xs bg-gray-100 px-2 py-1 rounded">{{ $event['expression'] }}</code>
                            </x-table.td>

                            <x-table.td class="w-3/12">
                                {{ $event['next_run'] }}
                            </x-table.td>

                            <x-table.td class="w-2/12">
                                {{ $event['timezone'] }}
                            </x-table.td>

                            <x-table.td class="w-1/12">
                                @if($event['runs_in_background'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ trans('settings.scheduled_tasks.background') }}
                                    </span>
                                @endif
                                @if($event['without_overlapping'])
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">
                                        {{ trans('settings.scheduled_tasks.no_overlap') }}
                                    </span>
                                @endif
                            </x-table.td>
                        </x-table.tr>
                    @empty
                        <x-table.tr>
                            <x-table.td colspan="5">
                                <x-empty-page alias="" group="" page="" hide-button-import hide-button-create />
                            </x-table.td>
                        </x-table.tr>
                    @endforelse
                </x-table.tbody>
            </x-table>
        </x-index.container>
    </x-slot>
</x-layouts.admin>

