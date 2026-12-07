<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Latetime;
use App\Models\Leave;
use App\Models\Overtime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckController extends Controller
{
    private function resolveMonth(?string $month): Carbon
    {
        if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
            } catch (\Exception $e) {
                // Fall back to current month below.
            }
        }

        return now()->startOfMonth();
    }

    private function sheetData(Request $request, bool $withSummaries = false): array
    {
        $monthStart = $this->resolveMonth($request->query('month'));
        $monthEnd = $monthStart->copy()->endOfMonth();

        $dates = [];
        for ($day = 1; $day <= $monthStart->daysInMonth; $day++) {
            $dates[] = $monthStart->copy()->day($day);
        }

        $startStr = $monthStart->format('Y-m-d');
        $endStr = $monthEnd->format('Y-m-d');

        $employees = Employee::with('schedules')->orderBy('name')->get();

        $attendances = Attendance::whereBetween('attendance_date', [$startStr, $endStr])
            ->where('type', 0)
            ->get()
            ->keyBy(fn ($row) => $row->emp_id . '|' . $row->attendance_date);

        $leaves = Leave::whereBetween('leave_date', [$startStr, $endStr])
            ->where('type', 1)
            ->get()
            ->keyBy(fn ($row) => $row->emp_id . '|' . $row->leave_date);

        $payload = [
            'employees' => $employees,
            'dates' => $dates,
            'month' => $monthStart->format('Y-m'),
            'monthLabel' => $monthStart->format('F Y'),
            'attendances' => $attendances,
            'leaves' => $leaves,
        ];

        if ($withSummaries) {
            $latetimes = Latetime::whereBetween('latetime_date', [$startStr, $endStr])
                ->get()
                ->keyBy(fn ($row) => $row->emp_id . '|' . $row->latetime_date);

            $overtimes = Overtime::whereBetween('overtime_date', [$startStr, $endStr])
                ->get()
                ->keyBy(fn ($row) => $row->emp_id . '|' . $row->overtime_date);

            $payload['summaries'] = $this->buildSummaries($employees, $dates, $attendances, $leaves, $latetimes, $overtimes);
        }

        return $payload;
    }

    private function durationToMinutes(?string $duration): int
    {
        if (!$duration) {
            return 0;
        }
        $parts = explode(':', $duration);
        if (count($parts) < 2) {
            return 0;
        }

        return ((int) $parts[0] * 60) + (int) $parts[1];
    }

    public static function formatMinutes(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0h 00m';
        }

        return sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
    }

    private function buildSummaries($employees, array $dates, $attendances, $leaves, $latetimes, $overtimes): array
    {
        $summaries = [];

        foreach ($employees as $employee) {
            $present = 0;
            $lateDays = 0;
            $lateMins = 0;
            $otMins = 0;
            $workedMins = 0;
            $schedule = $employee->schedules->first();

            foreach ($dates as $date) {
                $dateStr = $date->format('Y-m-d');
                $key = $employee->id . '|' . $dateStr;
                $attd = $attendances->get($key);
                $leave = $leaves->get($key);

                if ($attd) {
                    $present++;
                    if ((int) $attd->status === 0) {
                        $lateDays++;
                        $lateRow = $latetimes->get($key);
                        if ($lateRow) {
                            $lateMins += $this->durationToMinutes($lateRow->duration);
                        } elseif ($schedule) {
                            $inAt = Carbon::parse($dateStr . ' ' . $attd->attendance_time);
                            $schedIn = Carbon::parse($dateStr . ' ' . $schedule->time_in);
                            if ($inAt->gt($schedIn)) {
                                $lateMins += $schedIn->diffInMinutes($inAt);
                            }
                        }
                    }
                }

                if ($attd && $leave) {
                    $inAt = Carbon::parse($dateStr . ' ' . $attd->attendance_time);
                    $outAt = Carbon::parse($dateStr . ' ' . $leave->leave_time);
                    if ($outAt->lt($inAt)) {
                        $outAt->addDay();
                    }
                    $workedMins += $inAt->diffInMinutes($outAt);
                }

                $otRow = $overtimes->get($key);
                if ($otRow) {
                    $otMins += $this->durationToMinutes($otRow->duration);
                }
            }

            $summaries[$employee->id] = [
                'present' => $present,
                'late_days' => $lateDays,
                'late_minutes' => $lateMins,
                'overtime_minutes' => $otMins,
                'worked_minutes' => $workedMins,
            ];
        }

        return $summaries;
    }

    private function csvSafe(?string $value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

    public function index(Request $request)
    {
        return view('admin.check', $this->sheetData($request));
    }

    public function CheckStore(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|date_format:Y-m',
            'attd' => 'nullable|array',
            'attd.*' => 'array',
            'leave' => 'nullable|array',
            'leave.*' => 'array',
        ]);

        $monthStart = $this->resolveMonth($validated['month']);
        $startStr = $monthStart->format('Y-m-d');
        $endStr = $monthStart->copy()->endOfMonth()->format('Y-m-d');

        $employees = Employee::with('schedules')->get()->keyBy('id');

        $submittedAttd = [];
        foreach ($validated['attd'] ?? [] as $date => $empMap) {
            if (!is_string($date) || $date < $startStr || $date > $endStr) {
                continue;
            }
            foreach ($empMap as $empId => $flag) {
                if ($flag && $employees->has((int) $empId)) {
                    $submittedAttd[(int) $empId . '|' . $date] = [(int) $empId, $date];
                }
            }
        }

        $submittedLeave = [];
        foreach ($validated['leave'] ?? [] as $date => $empMap) {
            if (!is_string($date) || $date < $startStr || $date > $endStr) {
                continue;
            }
            foreach ($empMap as $empId => $flag) {
                if ($flag && $employees->has((int) $empId)) {
                    $submittedLeave[(int) $empId . '|' . $date] = [(int) $empId, $date];
                }
            }
        }

        $clientIp = $request->ip();

        DB::transaction(function () use ($startStr, $endStr, $employees, $submittedAttd, $submittedLeave, $clientIp) {
            $existingAttd = Attendance::whereBetween('attendance_date', [$startStr, $endStr])
                ->where('type', 0)
                ->get()
                ->keyBy(fn ($row) => $row->emp_id . '|' . $row->attendance_date);

            $deleteAttdIds = $existingAttd
                ->filter(fn ($row, $key) => !isset($submittedAttd[$key]))
                ->pluck('id')
                ->all();
            if ($deleteAttdIds) {
                Attendance::whereIn('id', $deleteAttdIds)->delete();
            }

            foreach ($submittedAttd as $key => [$empId, $date]) {
                if ($existingAttd->has($key)) {
                    continue;
                }
                $schedule = $employees->get($empId)->schedules->first();
                $record = new Attendance();
                $record->emp_id = $empId;
                $record->attendance_date = $date;
                $record->attendance_time = $schedule ? date('H:i:s', strtotime($schedule->time_in)) : '08:00:00';
                $record->status = 1;
                $record->type = 0;
                $record->source = 'manual';
                $record->punch_ip = $clientIp;
                $record->save();
            }

            $existingLeave = Leave::whereBetween('leave_date', [$startStr, $endStr])
                ->where('type', 1)
                ->get()
                ->keyBy(fn ($row) => $row->emp_id . '|' . $row->leave_date);

            $deleteLeaveIds = $existingLeave
                ->filter(fn ($row, $key) => !isset($submittedLeave[$key]))
                ->pluck('id')
                ->all();
            if ($deleteLeaveIds) {
                Leave::whereIn('id', $deleteLeaveIds)->delete();
            }

            foreach ($submittedLeave as $key => [$empId, $date]) {
                if ($existingLeave->has($key)) {
                    continue;
                }
                $schedule = $employees->get($empId)->schedules->first();
                $record = new Leave();
                $record->emp_id = $empId;
                $record->leave_date = $date;
                $record->leave_time = $schedule ? date('H:i:s', strtotime($schedule->time_out)) : '17:00:00';
                $record->status = 1;
                $record->type = 1;
                $record->source = 'manual';
                $record->punch_ip = $clientIp;
                $record->save();
            }
        });

        flash()->success('Saved', 'Attendance sheet updated for ' . $monthStart->format('F Y') . '.');

        return redirect()->route('check', ['month' => $validated['month']]);
    }

    public function sheetReport(Request $request)
    {
        return view('admin.sheet-report', $this->sheetData($request, true));
    }

    public function exportCsv(Request $request)
    {
        $data = $this->sheetData($request, true);
        $filename = 'tymora-dtr-' . $data['month'] . '.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Employee ID',
                'Employee Name',
                'Position',
                'Month',
                'Days Present',
                'Late Days',
                'Late Duration',
                'Overtime Duration',
                'Total Hours Worked',
            ]);

            foreach ($data['employees'] as $employee) {
                $s = $data['summaries'][$employee->id];
                fputcsv($handle, [
                    $employee->id,
                    $this->csvSafe($employee->name),
                    $this->csvSafe($employee->position),
                    $data['month'],
                    $s['present'],
                    $s['late_days'],
                    self::formatMinutes($s['late_minutes']),
                    self::formatMinutes($s['overtime_minutes']),
                    self::formatMinutes($s['worked_minutes']),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportXlsx(Request $request)
    {
        $data = $this->sheetData($request, true);
        $filename = 'tymora-dtr-' . $data['month'] . '.xlsx';

        $summaryRows = [[
            'Employee ID',
            'Employee Name',
            'Position',
            'Month',
            'Days Present',
            'Late Days',
            'Late Duration',
            'Overtime Duration',
            'Total Hours Worked',
        ]];

        $totPresent = 0;
        $totLateDays = 0;
        $totLateMins = 0;
        $totOtMins = 0;
        $totWorkedMins = 0;

        foreach ($data['employees'] as $employee) {
            $s = $data['summaries'][$employee->id];
            $totPresent += $s['present'];
            $totLateDays += $s['late_days'];
            $totLateMins += $s['late_minutes'];
            $totOtMins += $s['overtime_minutes'];
            $totWorkedMins += $s['worked_minutes'];

            $summaryRows[] = [
                $employee->id,
                $employee->name,
                $employee->position,
                $data['month'],
                $s['present'],
                $s['late_days'],
                self::formatMinutes($s['late_minutes']),
                self::formatMinutes($s['overtime_minutes']),
                self::formatMinutes($s['worked_minutes']),
            ];
        }

        $summaryRows[] = [
            '',
            'Total (' . $data['employees']->count() . ')',
            '',
            $data['month'],
            $totPresent,
            $totLateDays,
            self::formatMinutes($totLateMins),
            self::formatMinutes($totOtMins),
            self::formatMinutes($totWorkedMins),
        ];

        $dailyHeader = ['Employee', 'Position'];
        foreach ($data['dates'] as $date) {
            $dailyHeader[] = $date->format('d D');
        }
        $dailyRows = [$dailyHeader];

        foreach ($data['employees'] as $employee) {
            $row = [$employee->name, $employee->position];
            foreach ($data['dates'] as $date) {
                $key = $employee->id . '|' . $date->format('Y-m-d');
                $attd = $data['attendances']->get($key);
                $leave = $data['leaves']->get($key);
                if ($attd && $leave) {
                    $row[] = substr($attd->attendance_time, 0, 5) . '-' . substr($leave->leave_time, 0, 5);
                } elseif ($attd) {
                    $row[] = substr($attd->attendance_time, 0, 5);
                } else {
                    $row[] = 'Absent';
                }
            }
            $dailyRows[] = $row;
        }

        $tmpFile = storage_path('app/tymora_xlsx_' . uniqid('', true) . '.xlsx');
        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Unable to generate Excel file.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Payroll Summary" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Daily Attendance" sheetId="2" r:id="rId2"/>'
            . '</sheets></workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs></styleSheet>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildXlsxSheetXml($summaryRows, true));
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->buildXlsxSheetXml($dailyRows, false));
        $zip->close();

        try {
            $bytes = file_get_contents($tmpFile);
        } finally {
            @unlink($tmpFile);
        }

        if ($bytes === false) {
            abort(500, 'Unable to read generated Excel file.');
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($bytes),
        ]);
    }

    private function xlsxCol(int $index): string
    {
        $col = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $col = chr(65 + $rem) . $col;
            $n = intdiv($n - 1, 26);
        }

        return $col;
    }

    private function buildXlsxSheetXml(array $rows, bool $boldLastRow): string
    {
        $lastIdx = count($rows) - 1;
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $style = $rIdx === 0 ? 1 : (($boldLastRow && $rIdx === $lastIdx) ? 2 : 0);
            $xml .= '<row r="' . $rowNum . '">';
            foreach ($row as $cIdx => $val) {
                $ref = $this->xlsxCol($cIdx) . $rowNum;
                $sAttr = $style > 0 ? ' s="' . $style . '"' : '';
                if (is_int($val) || is_float($val)) {
                    $xml .= '<c r="' . $ref . '"' . $sAttr . '><v>' . $val . '</v></c>';
                } else {
                    $safe = htmlspecialchars($this->csvSafe((string) $val), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="' . $ref . '"' . $sAttr . ' t="inlineStr"><is><t>' . $safe . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }
}
