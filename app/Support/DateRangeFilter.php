<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DateRangeFilter
{
    public const INVALID_RANGE_MESSAGE = 'Rentang tanggal tidak valid. Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
    public const INVALID_FORMAT_MESSAGE = 'Rentang tanggal tidak valid. Gunakan format tanggal YYYY-MM-DD yang benar.';

    /**
     * Validate and extract optional start_date and end_date from the request.
     *
     * @return array{
     *   start_date: ?string,
     *   end_date: ?string,
     *   valid: bool,
     *   error: ?string,
     *   invalid_fields: array<int, string>
     * }
     */
    public static function parse(Request $request): array
    {
        $rawStart = trim((string) $request->query('start_date', ''));
        $rawEnd = trim((string) $request->query('end_date', ''));

        $startDate = $rawStart !== '' ? $rawStart : null;
        $endDate = $rawEnd !== '' ? $rawEnd : null;

        $validator = Validator::make(
            ['start_date' => $startDate, 'end_date' => $endDate],
            [
                'start_date' => ['nullable', 'date_format:Y-m-d'],
                'end_date' => ['nullable', 'date_format:Y-m-d'],
            ]
        );

        if ($validator->fails()) {
            $invalidFields = [];
            if ($validator->errors()->has('start_date')) {
                $invalidFields[] = 'start_date';
            }
            if ($validator->errors()->has('end_date')) {
                $invalidFields[] = 'end_date';
            }

            return [
                'start_date' => null,
                'end_date' => null,
                'valid' => false,
                'error' => self::INVALID_FORMAT_MESSAGE,
                'invalid_fields' => $invalidFields,
            ];
        }

        if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
            return [
                'start_date' => null,
                'end_date' => null,
                'valid' => false,
                'error' => self::INVALID_RANGE_MESSAGE,
                'invalid_fields' => ['start_date', 'end_date'],
            ];
        }

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'valid' => true,
            'error' => null,
            'invalid_fields' => [],
        ];
    }
}

