@extends('layouts.app')

@section('bare', '1')

@section('content')
    <div data-chat-screen @if(isset($conversation)) data-open @endif class="flex min-h-0 w-full flex-1 overflow-hidden border-t border-line">
        <aside data-chat-list>
            @include('messages.list')
        </aside>

        <section data-chat-pane>
            @yield('thread')
        </section>
    </div>
@endsection
