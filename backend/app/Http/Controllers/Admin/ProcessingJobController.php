<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProcessingJob;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProcessingJobController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(ProcessingJob::LABELS))],
            'customer_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        abort_if(isset($filters['customer_id']) && ! $request->user()->can('users.view'), 403);

        $jobs = ProcessingJob::query()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['customer_id'] ?? null, fn ($query, $customer) => $query->where('user_id', $customer))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.jobs.index', ['jobs' => $jobs, 'statuses' => ProcessingJob::LABELS]);
    }
}
