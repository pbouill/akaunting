<x-layouts.admin>
    <x-slot name="title">{{ trans('settings.backup.title') }}</x-slot>

    <x-slot name="buttons">
        <x-form id="create-backup-form" method="POST" :route="['settings.backup.create']">
            <x-form.input.hidden name="backup_type" value="database" />
            <x-button type="submit" class="relative flex items-center justify-center bg-green hover:bg-green-700 text-white px-3 py-1.5 text-sm rounded-lg disabled:bg-green-100">
                <span class="material-icons text-lg mr-2">backup</span>
                {{ trans('settings.backup.create') }}
            </x-button>
        </x-form>
    </x-slot>

    <x-slot name="content">
        {{-- Backup Schedule Settings --}}
        <x-form.container>
            <x-form id="backup-settings-form" method="POST" :route="['settings.backup.settings']">
                <x-form.section>
                    <x-slot name="head">
                        <x-form.section.head title="{{ trans('settings.backup.scheduled.title') }}" description="{{ trans('settings.backup.scheduled.description') }}" />
                    </x-slot>

                    <x-slot name="body">
                        <x-form.group.select
                            name="backup_schedule"
                            label="{{ trans('settings.backup.scheduled.frequency') }}"
                            :options="[
                                'disabled' => trans('general.disabled'),
                                'daily' => trans('recurring.daily'),
                                'weekly' => trans('recurring.weekly'),
                                'monthly' => trans('recurring.monthly'),
                            ]"
                            :selected="setting('backup.schedule', 'daily')"
                        />

                        <x-form.group.text
                            name="backup_time"
                            label="{{ trans('settings.backup.scheduled.time') }}"
                            value="{{ setting('backup.time', '02:00') }}"
                            placeholder="02:00"
                        />

                        <x-form.group.text
                            name="backup_retention"
                            label="{{ trans('settings.backup.scheduled.retention') }}"
                            value="{{ setting('backup.retention', 30) }}"
                            placeholder="30"
                        />

                        <x-form.group.toggle
                            name="backup_cloud_enabled"
                            label="{{ trans('settings.backup.cloud.enabled') }}"
                            :value="setting('backup.cloud_enabled', false)"
                        />

                        <x-form.group.select
                            name="backup_cloud_disk"
                            label="{{ trans('settings.backup.cloud.disk') }}"
                            :options="[
                                's3' => 'Amazon S3 / S3 Compatible',
                            ]"
                            :selected="setting('backup.cloud_disk', 's3')"
                        />
                    </x-slot>

                    <x-slot name="foot">
                        <x-form.buttons :cancel="url()->previous()" />
                    </x-slot>
                </x-form.section>
            </x-form>
        </x-form.container>

        <div class="mt-8">
        <x-index.container>
            <x-index.search
                search-string="App\Models\Setting\Category"
                bulk-action="App\BulkActions\Settings\Categories"
            />

            <x-table>
                <x-table.thead>
                    <x-table.tr class="flex items-center px-1">
                        <x-table.th class="ltr:pr-6 rtl:pl-6 hidden sm:table-cell" override="class">
                            <x-index.bulkaction.all />
                        </x-table.th>
                        <x-table.th class="w-4/12">{{ trans('general.name') }}</x-table.th>
                        <x-table.th class="w-3/12">{{ trans('settings.backup.type') }}</x-table.th>
                        <x-table.th class="w-2/12">{{ trans('settings.backup.size') }}</x-table.th>
                        <x-table.th class="w-2/12">{{ trans('general.created') }}</x-table.th>
                        <x-table.th class="w-1/12" kind="right">{{ trans('general.actions') }}</x-table.th>
                    </x-table.tr>
                </x-table.thead>

                <x-table.tbody>
                    @forelse($backups as $backup)
                        <x-table.tr href="#">
                            <x-table.td class="ltr:pr-6 rtl:pl-6 hidden sm:table-cell" override="class">
                                <x-index.bulkaction.single id="{{ md5($backup['filename']) }}" name="{{ $backup['filename'] }}" />
                            </x-table.td>

                            <x-table.td class="w-4/12 truncate">
                                <span class="font-medium">{{ $backup['filename'] }}</span>
                            </x-table.td>

                            <x-table.td class="w-3/12">
                                {{ $backup['type'] }}
                            </x-table.td>

                            <x-table.td class="w-2/12">
                                {{ $backup['size'] }}
                            </x-table.td>

                            <x-table.td class="w-2/12">
                                <x-date :date="$backup['created_at']" />
                            </x-table.td>

                            <x-table.td class="w-1/12" kind="right">
                                <x-dropdown id="dropdown-backup-{{ md5($backup['filename']) }}">
                                    <x-slot name="trigger">
                                        <span class="material-icons pointer-events-none">more_horiz</span>
                                    </x-slot>

                                    <x-dropdown.link href="{{ route('settings.backup.download', $backup['filename']) }}">
                                        {{ trans('general.download') }}
                                    </x-dropdown.link>

                                    @if(setting('backup.cloud_enabled', false))
                                        <x-form id="upload-cloud-form-{{ md5($backup['filename']) }}" method="POST" :route="['settings.backup.upload-cloud', $backup['filename']]">
                                            <button type="submit" class="w-full flex items-center px-2 h-9 leading-9 whitespace-nowrap text-sm font-medium text-black rounded-md cursor-pointer disabled:opacity-50 hover:bg-gray-100">
                                                {{ trans('settings.backup.cloud.upload') }}
                                            </button>
                                        </x-form>
                                    @endif

                                    <x-delete-link
                                        :route="route('settings.backup.destroy', $backup['filename'])"
                                        :text="trans('general.delete')"
                                    />
                                </x-dropdown>
                            </x-table.td>
                        </x-table.tr>
                    @empty
                        <x-table.tr>
                            <x-table.td colspan="6">
                                <x-empty-data
                                    :title="trans('settings.backup.empty')"
                                    :description="trans('settings.backup.empty_description')"
                                    :icon="'backup'"
                                />
                            </x-table.td>
                        </x-table.tr>
                    @endforelse
                </x-table.tbody>
            </x-table>
        </x-index.container>
        </div>
    </x-slot>
</x-layouts.admin>

