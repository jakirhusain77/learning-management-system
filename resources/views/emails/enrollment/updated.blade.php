@component('mail::message')
    # Data
    Enrollment status is changed to  <?php echo $status ? 'Active' : 'Deactive' ?>

    Thanks,
    {{ config('app.name') }}
@endcomponent
