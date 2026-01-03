<?php

namespace App\Exports;

use App\Models\ExpenseDetail;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ExpenseDetailsExport implements FromCollection, WithHeadings
{
    protected $expenseGroupId;
    protected $search;
    protected $startDate;
    protected $endDate;

    public function __construct(int $expenseGroupId, string $search, string $startDate, string $endDate)
    {
        $this->expenseGroupId = $expenseGroupId;
        $this->search = $search;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return ExpenseDetail::where('expense_group_id', $this->expenseGroupId)
            ->when($this->search, function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                      ->orWhere('description', 'like', "%{$this->search}%");
            })
            ->when($this->startDate && $this->endDate, function ($query) {
                $query->whereBetween('date', [$this->startDate, $this->endDate]);
            })
            ->get()
            ->map(function ($detail) {
                return [
                    'ID' => $detail->id,
                    'Expense Group ID' => $detail->expense_group_id,
                    'Name' => $detail->name,
                    'Amount' => $detail->amount,
                    'Date' => $detail->date->format('Y-m-d'),
                    'Description' => $detail->description,
                    'Created At' => $detail->created_at->format('Y-m-d H:i:s'),
                    'Updated At' => $detail->updated_at->format('Y-m-d H:i:s'),
                ];
            });
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'ID',
            'Expense Group ID',
            'Name',
            'Amount',
            'Date',
            'Description',
            'Created At',
            'Updated At',
        ];
    }
}
