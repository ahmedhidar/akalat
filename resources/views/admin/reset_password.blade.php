<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <title>Document</title>
</head>
<body>
    <div class="container">
        <h1 class="my-5">admin login page</h1>
        {{-- @if($errors->any())
        @foreach ($errors->all() as $error)
        <div class="alert alert-danger" role="alert">
            {{$error}}
          </div>
          @endforeach
          @endif --}}
          @if(Session::has('error'))
          <div class="alert alert-danger" role="alert">
            {{Session::get('error')}}
            </div>
            @endif
            @if(Session::has('success'))
            <div class="alert alert-success" role="alert">
              {{Session::get('success')}}
              </div>
              @endif
            
        
        <form action="{{route('admin.reset_password_submit')}}" method="POST">
            @csrf
            <input type="hidden" name="email" value="{{$email}}">
            <input type="hidden" name="token" value="{{$token}}">
            <div class="mb-3">
                <label for="exampleInputEmail1" class="form-label">New password</label>
                <input type="password" name="password" class="form-control" id="exampleInputEmail1" aria-describedby="emailHelp">
                <div id="emailHelp" class="form-text">We'll never share your email with anyone else.</div>
            </div>
            <div class="mb-3">
                <label for="exampleInputPassword1" class="form-label"> confirm Password</label>
                <input type="password" name="password_confirmation" class="form-control" id="exampleInputPassword1">
            </div>

    <button type="submit" class="btn btn-primary">Submit</button>
</form>
</div>
</body>
</html>