<?php

namespace App\Exports;

use App\Models\ExpenseGroup;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

class ExpenseGroupsExport implements FromCollection, WithHeadings, WithStyles
{
    protected $startDate;
    protected $endDate;

    public function __construct($startDate = null, $endDate = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $data = new Collection();

        $groups = ExpenseGroup::query()
            ->when($this->startDate || $this->endDate, function ($query) {
                $query->whereHas('expenseDetails', function ($q) {
                    $q->when($this->startDate, function ($sq) {
                        $sq->whereDate('date', '>=', $this->startDate);
                    })
                    ->when($this->endDate, function ($sq) {
                        $sq->whereDate('date', '<=', $this->endDate);
                    });
                });
            })
            ->with(['expenseDetails' => function ($query) {
                $query->when($this->startDate, function ($q) {
                    $q->whereDate('date', '>=', $this->startDate);
                })
                ->when($this->endDate, function ($q) {
                    $q->whereDate('date', '<=', $this->endDate);
                });
            }])->get();

        foreach ($groups as $group) {
            // Group Row
            $data->push([
                'Group: ' . $group->name,
                '',
                '',
                '',
                $group->description
            ]);

            // Header for details
            $data->push([
                'ID',
                'Name',
                'Amount',
                'Date',
                'Description'
            ]);

            $totalAmount = 0;
            foreach ($group->expenseDetails as $detail) {
                $data->push([
                    $detail->id,
                    $detail->name,
                    $detail->amount,
                    $detail->date->format('Y-m-d'),
                    $detail->description
                ]);
                $totalAmount += $detail->amount;
            }

            // Summary Row for group
            $data->push([
                '',
                'Total for ' . $group->name,
                $totalAmount,
                '',
                ''
            ]);

            // Empty row for spacing
            $data->push(['', '', '', '', '']);
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Group/ID',
            'Name',
            'Amount',
            'Date',
            'Description',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row as header
            1    => ['font' => ['bold' => true]],
        ];
    }
}
