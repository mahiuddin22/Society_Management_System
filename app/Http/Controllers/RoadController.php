<?php

#TODO::Ajax request check if already road exist

namespace App\Http\Controllers;

use App\Models\Plot;
use App\Models\Road;
use Exception;
use Illuminate\Http\Request;

class RoadController extends Controller
{
    public function index()
    {
        $data['roads'] = Road::where('number', 'like', '%' . request()->get('search') . '%')->paginate(25);
        return view('admin.roads.index', $data);
    }

    public function show($id)
    {
        $road = Road::findOrFail($id);

        $plots = Plot::with(['plotType', 'units.plotType'])
            ->withCount('units')
            ->withSum('units as occupied_sum', 'occupied_flat')
            ->withSum('units as monthly_total_sum', 'total_amount')
            ->where('road_id', $road->id)
            ->orderBy('holding_no')
            ->paginate(24)
            ->withQueryString();

        $summary = [
            'total_plots' => Plot::where('road_id', $road->id)->count(),
            'total_members' => \App\Models\PlotAndUnit::where('road_id', $road->id)->count(),
            'total_flats' => (int) Plot::where('road_id', $road->id)->sum('total_flat'),
            'monthly_total' => (float) \App\Models\PlotAndUnit::where('road_id', $road->id)->sum('total_amount'),
        ];

        $pageTitle = 'Road - ' . $road->number;

        return view('admin.roads.show', compact('road', 'plots', 'summary', 'pageTitle'));
    }

    public function store(Request $request)
    {
        $request->merge(['number' => trim((string) $request->input('number'))]);
        $request->validate([
            'number' => [
                'required', 'string', 'max:21', 'unique:roads,number',
                function ($attribute, $value, $fail) {
                    if (ctype_digit($value) && Road::whereRaw('number REGEXP ?', ['^[0-9]+$'])
                        ->whereRaw('CAST(number AS UNSIGNED) = ?', [(int) $value])->exists()) {
                        $fail('This road number already exists. Leading zeros do not make a different road number.');
                    }
                },
            ],
        ]);

        Road::create([
            'number' => $request->number,
        ]);

        return redirect()->route('admin.roads.index')->with('success', 'Road created successfully.');
    }

    public function edit($id)
    {
        $data['road'] = Road::findOrFail($id);
        return view('admin.roads.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $request->merge(['number' => trim((string) $request->input('number'))]);
        $request->validate([
            'number' => [
                'required', 'string', 'max:21', 'unique:roads,number,' . $id,
                function ($attribute, $value, $fail) use ($id) {
                    if (ctype_digit($value) && Road::where('id', '<>', $id)
                        ->whereRaw('number REGEXP ?', ['^[0-9]+$'])
                        ->whereRaw('CAST(number AS UNSIGNED) = ?', [(int) $value])->exists()) {
                        $fail('This road number already exists. Leading zeros do not make a different road number.');
                    }
                },
            ],
        ]);

        Road::findOrFail($id)->update([
            'number' => $request->number,
        ]);

        return redirect()->route('admin.roads.index')->with('success', 'Road updated successfully.');
    }

    public function destroy($id)
    {
         try {
            Road::findOrFail($id)->delete();

            return redirect()
                ->route('admin.roads.index')
                ->with('success', 'Road deleted successfully.');

        } catch (Exception $e) {

            return redirect()
                ->route('admin.roads.index')
                ->with('error', 'This road cannot be deleted because it is already associated with plot and unit records.');
        }
    }

}
