<!doctype html> 
<html lang="de">
   <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>{{ setting('hotel_name') }} - {{ __('Entwicklungsphase') }}</title>
      <link rel="stylesheet" href="https://unpkg.com/flowbite@1.5.1/dist/flowbite.min.css"/>
      <script src="https://unpkg.com/flowbite@1.5.1/dist/flowbite.js"></script>
      <link rel="stylesheet" href="/assets/css/app.59bf0391.css?t=10062026111500">
      <link rel="stylesheet" href="/assets/css/app.0843493d.css?t=10062026111500">
      <script type="module" src="/assets/js/app.409a1fc8.js?=v0.1"></script>
      @vite([ 'resources/themes/' . setting('theme') . '/css/app.css', 'resources/themes/' . setting('theme') . '/js/app.js' ], 'build') 
   </head>
   <body class="h-screen overflow-hidden relative">
      <x-messages.flash-messages />
      <div class="w-full h-full grid grid-cols-12">
         {{-- Linke Seite --}} 
         <div class="col-span-12 md:col-span-5 lg:col-span-4 xl:col-span-3 bg-primary p-10 flex flex-col gap-5">
            <p class="text-2xl text-textColor font-bold"> Aktuelles </p>
            <div class="flex flex-col gap-2 w-full relative z-10">
               @foreach($tasks as $task) 
               <div class="bg-darkie h-32 rounded-xl p-2 flex gap-3 relative">
                  <div class="!min-w-[110px] max-w-[110px] habbo-background !bg-auto h-full relative overflow-hidden border-2 border-secondary rounded-xl flex items-center justify-center"> <img style="image-rendering: pixelated;" class="transition duration-300 ease-in-out hover:scale-105 mt-10 absolute min-w-[128px]" src="{{ setting('avatar_imager') }}{{ $task->user->look }}&direction=3&head_direction=3&gesture=sml&action=wav&frame=0" alt="" > </div>
                  <div class="flex flex-col gap-2 w-full">
		     <img style="image-rendering: pixelated;" class="transition duration-300 ease-in-out hover:scale-105 absolute min-w-[10px]" src="{{ setting('avatar_imager') }}{{ $task->user->look }}&direction=2&head_direction=2&action=gesture=nrm&gesture=&size=s&headonly=1" alt="" >
                     <div class="flex gap-2 items-center border-2 border-secondary bg-primary rounded-xl pl-2 pr-5 py-1 w-max"><i class="nickname-icon"></i> <span class="text-textColor font-semibold">  {{ $task->user?->username }} </span> </div>
                     <div class="flex h-full text-sm break-words text-white"> {{ $task->task }} </div>
                     <div class="flex justify-end"> @if($task->completed) <span class="text-green-400 text-xs font-bold"> &#9989; Abgeschlossen </span> @else <span class="text-yellow-400 text-xs font-bold"> &#9203; In Arbeit </span> @endif </div>
                  </div>
               </div>
               @endforeach {{ $tasks->links() }} 
            </div>
            <div class="mt-auto">
               <footer class="mt-auto mb-2 flex px-6 w-full mx-auto items-center gap-2">
                  <div class="w-20 h-20 rounded-lg flex items-center justify-center"> <img src="/assets/images/maintenance/hubbo_h_letter.png" alt=""> </div>
                  <p class="text-textColor/70 font-light text-xs"> <span class="font-semibold text-tertiary"> {{ setting('hotel_name') }}CC</span> | {{ date('Y') }} &#169; <b>Sulake Corporation Ltd</b> und <b>HABBO&reg;</b> sind eigenst&auml;ndige Warenzeichen und stehen in keinerlei Bezug zu habbo.li. Alle Bildmaterialien, welche auf dieser Webseite verwendet werden, unterliegen dem Recht von Sulake Corporation Oy.</p>
               </footer>
            </div>
         </div>
         {{-- Rechte Seite --}} 
         <div class="col-span-12 md:col-span-7 lg:col-span-8 xl:col-span-9 habbo-background hidden md:flex flex-col items-center justify-center">
            <div class="max-w-4xl w-full p-3 flex flex-col gap-3">
               <div class="p-3 flex flex-col items-center"> <img src="{{ setting('cms_logo') }}" alt="Logo" class="max-h-[180px]"> </div>
               <div class="bg-black/70 rounded-2xl p-10 shadow-2xl">
                  <h2 class="text-4xl font-extrabold uppercase tracking-wide text-white text-center"> Entwicklungsarbeiten </h2>
                  <div class="mt-6 text-white text-lg leading-relaxed"> {!! setting('maintenance_message') !!} </div>
                  <div class="mt-8 flex justify-center"> <a href="https://discord.gg/hubbo" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-3 font-semibold uppercase rounded-lg px-5 py-3 select-none shadow-md" style="background-color:#2C2F33;color:#fff;box-shadow:0 4px 0 #23272A;"> Discord beitreten </a> </div>
               </div>
            </div>
         </div>
      </div>
      @guest 
      <div class="absolute top-6 right-6 z-50">
         <x-modals.modal-wrapper>
            <button @click="open = !open" class="uppercase font-semibold bg-quinary rounded text-white p-2 border-t-4 border-t-[#5cb534] border-b-4 border-b-[#3a7c1c] transition duration-200 hover:scale-[102%]"> Mitarbeiter Login </button> 
            <x-modals.regular-modal x-model="show {{ session()->get('wrong-auth') }}">
               <x-auth.login-form />
            </x-modals.regular-modal>
         </x-modals.modal-wrapper>
      </div>
      @endguest <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" defer></script> 
   </body>
</html>
