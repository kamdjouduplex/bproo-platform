@extends('layouts.app')

@section('title', 'Clients')

@section('content')
    <div class="page-head">
        <div>
            <h1>Clients</h1>
            <p class="lede">Particuliers, grossistes et revendeurs. Le client comptant sert aux ventes sans crédit.</p>
        </div>
        <a class="btn" href="{{ route('customers.create') }}">Nouveau client</a>
    </div>
    <form class="filters" method="GET">
        <label>Recherche <input name="q" value="{{ request('q') }}" placeholder="Nom ou téléphone"></label>
        <label class="check"><input type="checkbox" name="tous" value="1" @checked(request()->boolean('tous'))> Inclure les inactifs</label>
        <button type="submit">Filtrer</button>
    </form>
    <section class="panel">
        @if ($customers->isEmpty())
            <div class="empty">Aucun client.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nom</th><th>Téléphone</th><th>Catégorie</th><th class="num">Solde dû</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($customers as $customer)
                        <tr>
                            <td><a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a> @unless($customer->is_active)<span class="muted">inactif</span>@endunless</td>
                            <td>{{ $customer->phone }}</td>
                            <td>{{ $customer->category }}</td>
                            <td class="num">@money($customer->balance())</td>
                            <td><a href="{{ route('customers.edit', $customer) }}">Modifier</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pager', ['rows' => $customers])
        @endif
    </section>
@endsection
