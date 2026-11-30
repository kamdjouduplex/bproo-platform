<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                @if ($kind === 'sale_packaging')<th>Facteur</th>@endif
                @if ($kind === 'payment_method')<th>Code</th>@endif
                <th>Actif</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @foreach ($rows as $row)
            @php
                $update = $kind === 'expense'
                    ? route('references.expenses.update', $row)
                    : route('references.update', $row);
                $destroy = $kind === 'expense'
                    ? route('references.expenses.destroy', $row)
                    : route('references.destroy', $row);
                $formId = ($kind === 'expense' ? 'cat-' : 'ref-').$row->id;
            @endphp
            <tr>
                <td><input form="{{ $formId }}" name="name" value="{{ $row->name }}" required></td>
                @if ($kind === 'sale_packaging')
                    <td><input form="{{ $formId }}" type="number" min="2" max="10000" name="factor" value="{{ $row->factor }}" required aria-label="Facteur de {{ $row->name }}"></td>
                @endif
                @if ($kind === 'payment_method')
                    <td class="muted">{{ $row->code }}</td>
                @endif
                <td><label class="check"><input form="{{ $formId }}" type="checkbox" name="is_active" value="1" @checked($row->is_active)> Actif</label></td>
                <td>
                    <div class="actions">
                        <form id="{{ $formId }}" method="POST" action="{{ $update }}">
                            @csrf
                            @method('PUT')
                        </form>
                        <button form="{{ $formId }}" class="secondary" type="submit">Enregistrer</button>
                        <form method="POST" action="{{ $destroy }}" data-confirm="Supprimer « {{ $row->name }} » ?">
                            @csrf
                            @method('DELETE')
                            <button class="danger" type="submit">Supprimer</button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
