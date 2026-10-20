@props(['colspan', 'message'])
<tr>
    <td colspan="{{ $colspan }}" class="px-6 py-12 text-center">
        <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-gray-100">
            <x-icon name="x-mark" class="size-6 text-gray-500" />
        </div>
        <p class="text-base font-semibold text-gray-950">{{ $message }}</p>
    </td>
</tr>
