@extends('layouts.app')

@section('title', 'Archivio')

@section('content')
    <div class="row">
        <div class="col">
            <a class="btn btn-primary" href="{{ route('donation.report') }}">Scarica Report Donazioni</a>
        </div>
    </div>

    <br>

    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-body">
                    <x-larastrap::form method="GET" route="celo.archive" :buttons="[['label' => 'Cerca']]">
                        <x-larastrap::text label="Ricerca" name="search" placeholder="Cerca" :value="$search" />
                        <x-larastrap::radios label="Stato" name="status" :options="App\Donation::statuses()" :value="$status" />
                        <x-larastrap::select-model label="Richiedente" name="receiver" :options="App\Institute::orderBy('name', 'asc')->get()" :extra_options="[0 => 'Nessuno']" :value="$receiver" />
                    </x-larastrap::form>
                </div>
            </div>
        </div>
    </div>

    <hr>

    <div class="celo primary-1">
    	<div class="row">
            <div class="col">
                @if($donations->isEmpty())
                    <div class="alert alert-info">
                        <p>
                            Non ci sono oggetti.
                        </p>
                    </div>
                @else
                    <table class="table">
                        <thead>
                            <tr>
                                <th width="30%">Titolo</th>
                                <th width="15%">Utente</th>
                                <th width="10%">Data Creazione</th>
                                <th width="10%">Data Assegnazione</th>
                                <th width="10%">Stato</th>
                                <th width="15%">Assegnato da</th>
                                <th width="10%">&nbsp;</th>
                            </tr>
                        </thead>
                        <tbody>
            				@foreach($donations as $donation)
                                <tr>
                                    <td>{{ $donation->title }}</td>
                                    <td>{{ $donation->user->printableName() }}</td>
                                    <td>{{ printableDate($donation->created_at, 'short') }}</td>
                                    <td>{{ printableDate($donation->assignation_date, 'short') }}</td>
                                    <td>{{ $donation->printableStatus() }}</td>
                                    <td>{!! $donation->receivingInstitutes()->pluck('name')->join('<br>') !!}</td>
                                    <td class="text-end">
                                        @if($donation->status == 'pending')
                                            <a class="btn btn-default" href="{{ route('donation.my', $donation->id) }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        @endif

                                        <button class="btn btn-default show-details" data-endpoint="celo" data-item-id="{{ $donation->id }}">
                                            <i class="bi bi-search"></i>
                                        </button>
                                    </td>
                                </tr>
            				@endforeach
                        </tbody>
                    </table>

                    {{ $donations->links() }}
                @endif
    		</div>
    	</div>
    </div>
@endsection
