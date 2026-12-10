@extends('layouts.app')
@section('title', 'System Status')

@section('content')
    <h1>System Status</h1>

    <div class="card">
        <h2 style="margin-top:0;font-size:18px;">Connections</h2>
        <table>
            @foreach ($checks as $name => $check)
                <tr>
                    <td style="width:160px"><strong>{{ $name }}</strong></td>
                    <td class="{{ $check['ok'] ? 'ok-text' : 'bad-text' }}">{{ $check['ok'] ? 'OK' : 'FAILED' }}</td>
                    <td class="muted">{{ $check['info'] }}</td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="card">
        <h2 style="margin-top:0;font-size:18px;">Environment</h2>
        <table>
            @foreach ($config as $key => $value)
                <tr><td style="width:200px" class="muted">{{ $key }}</td><td>{{ $value }}</td></tr>
            @endforeach
        </table>
    </div>
@endsection
