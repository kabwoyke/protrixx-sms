<?php

declare(strict_types=1);

namespace App\Domain\Classes\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\Stream;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class SaveStream
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(string $name, ?string $streamId = null): Stream
    {
        $data = Validator::make(['name' => trim($name)], [
            'name' => ['required', 'string', 'max:40', Rule::unique('streams', 'name')->where('tenant_id', Tenancy::current())->ignore($streamId)],
        ])->validate();

        $stream = $streamId === null ? new Stream : Stream::query()->findOrFail($streamId);
        $before = $stream->exists ? ['name' => $stream->name] : null;
        $stream->fill($data)->save();
        $this->audit->handle('stream.saved', $stream, $before, ['name' => $stream->name]);

        return $stream;
    }
}
