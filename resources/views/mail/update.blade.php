<p>New batch of games matching your wishlist</p>

<ul>
    @foreach($notifications as $notification)
        <li>
            <a href="{{ $notification['url'] }}" target="_blank">{{ $notification['title'] }}</a>
        </li>
    @endforeach
</ul>

