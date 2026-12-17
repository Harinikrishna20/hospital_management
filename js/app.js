(function ($) {
    'use strict';

    function notify(message, type) {
        var $toast = $('.toast');
        $toast.stop(true, true).removeClass('error success').addClass(type || 'success').text(message).fadeIn(150);
        window.setTimeout(function () { $toast.fadeOut(250); }, 4200);
    }

    $('.menu-toggle').on('click', function () {
        $('.sidebar').toggleClass('sidebar-open');
        $('.app-shell').toggleClass('nav-open');
    });

    $('.validate-form').on('submit', function (event) {
        var $form = $(this);
        if (!this.checkValidity()) {
            event.preventDefault();
            this.reportValidity();
            return;
        }
        var mobilePattern = /^[0-9+() -]{7,20}$/;
        var $mobile = $form.find('input[name="mobile"]');
        var $emergency = $form.find('input[name="emergency_contact"]');
        if (($mobile.length && !mobilePattern.test($mobile.val())) ||
            ($emergency.length && !mobilePattern.test($emergency.val()))) {
            event.preventDefault();
            notify('Enter a valid contact number.', 'error');
        }
    });

    var $departmentSelect = $('#department-select');
    var $doctorSelect = $('#doctor-select');
    var $dateSelect = $('#availability-date');
    var $timeSelect = $('#time-select');
    function resetAvailability(dateMessage) {
        $dateSelect.prop('disabled', true).empty().append($('<option>').val('').text(dateMessage));
        $timeSelect.prop('disabled', true).empty().append($('<option>').val('').text('Select a date first'));
    }
    if ($departmentSelect.length) {
        $departmentSelect.on('change', function () {
            var departmentId = $(this).val();
            $doctorSelect.prop('disabled', true).empty().append($('<option>').val('').text('Loading doctors…'));
            resetAvailability('Select a doctor first');
            $('#doctor-fee').text('Select a doctor to see their specialization and consultation fee.');
            var $cards = $('#doctor-cards').empty();
            if (!departmentId) {
                $doctorSelect.empty().append($('<option>').val('').text('Select a department first'));
                $cards.text('Choose a department to browse doctors.');
                return;
            }
            $.getJSON('actions/get_doctors.php', { department_id: departmentId }).done(function (doctors) {
                $doctorSelect.empty().append($('<option>').val('').text('Select a doctor'));
                if (!doctors.length) {
                    $doctorSelect.append($('<option>').val('').text('No doctors in this department'));
                    $cards.text('No active doctors are available in this department.');
                    return;
                }
                $.each(doctors, function (_, doctor) {
                    $doctorSelect.append($('<option>').val(doctor.id).text(doctor.full_name + ' · ' + doctor.specialization).attr('data-fee', doctor.consultation_fee));
                    var $card = $('<div class="doctor-card">');
                    $card.append($('<span class="doctor-avatar">').text(doctor.full_name.charAt(4) || doctor.full_name.charAt(0)));
                    var $details = $('<div>');
                    $details.append($('<strong>').text(doctor.full_name));
                    $details.append($('<span>').text(doctor.specialization));
                    $card.append($details).append($('<b>').text('₹' + Number(doctor.consultation_fee).toLocaleString('en-IN')));
                    $cards.append($card);
                });
                $doctorSelect.prop('disabled', false);
            }).fail(function () {
                $doctorSelect.empty().append($('<option>').val('').text('Could not load doctors'));
                $cards.text('Doctor information is temporarily unavailable.');
                notify('Could not retrieve doctors for this department.', 'error');
            });
        });

        $doctorSelect.on('change', function () {
            var doctorId = $(this).val();
            resetAvailability('Loading available dates…');
            if (!doctorId) {
                resetAvailability('Select a doctor first');
                $('#doctor-fee').text('Select a doctor to see their specialization and consultation fee.');
                return;
            }
            var fee = Number($('#doctor-select option:selected').data('fee'));
            $('#doctor-fee').text('Consultation fee · ₹' + fee.toLocaleString('en-IN'));
            $.getJSON('actions/get_available_dates.php', { doctor_id: doctorId }).done(function (dates) {
                $dateSelect.empty();
                if (!dates.length) {
                    $dateSelect.append($('<option>').val('').text('No available dates'));
                    return;
                }
                $dateSelect.append($('<option>').val('').text('Choose a date'));
                $.each(dates, function (_, date) {
                    var label = new Date(date + 'T12:00:00').toLocaleDateString('en', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
                    $dateSelect.append($('<option>').val(date).text(label));
                });
                $dateSelect.prop('disabled', false);
            }).fail(function () {
                resetAvailability('Could not load dates');
                notify('Could not retrieve the doctor’s available dates.', 'error');
            });
        });

        $dateSelect.on('change', function () {
            var doctorId = $doctorSelect.val();
            var date = $(this).val();
            $timeSelect.prop('disabled', true).empty().append($('<option>').val('').text('Loading available times…'));
            if (!doctorId || !date) {
                $timeSelect.empty().append($('<option>').val('').text('Select a date first'));
                return;
            }
            $.getJSON('actions/get_available_slots.php', { doctor_id: doctorId, date: date }).done(function (slots) {
                $timeSelect.empty();
                if (!slots.length) {
                    $timeSelect.append($('<option>').val('').text('No available time slots'));
                    return;
                }
                $timeSelect.append($('<option>').val('').text('Choose a time'));
                $.each(slots, function (_, slot) {
                    function formatTime(value) {
                        var parts = value.split(':');
                        var hour = Number(parts[0]);
                        return ((hour + 11) % 12 + 1) + ':' + parts[1] + (hour >= 12 ? ' PM' : ' AM');
                    }
                    $timeSelect.append($('<option>').val(slot.id).text(formatTime(slot.start_time) + ' – ' + formatTime(slot.end_time)));
                });
                $timeSelect.prop('disabled', false);
            }).fail(function () {
                $timeSelect.empty().append($('<option>').val('').text('Availability unavailable'));
                notify('Could not retrieve appointment times.', 'error');
            });
        });
    }

    $('#appointment-form').on('submit', function (event) {
        event.preventDefault();
        if (!this.checkValidity()) {
            this.reportValidity();
            return;
        }
        var $form = $(this);
        if (!window.confirm('Submit this appointment request?')) return;
        var $button = $form.find('button[type="submit"]');
        $button.prop('disabled', true).text('Submitting…');
        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            notify(response.message, 'success');
            window.setTimeout(function () { window.location.href = response.redirect; }, 900);
        }).fail(function (xhr) {
            var response = xhr.responseJSON || {};
            notify(response.error || 'Appointment request failed. Please try again.', 'error');
            $button.prop('disabled', false).html('Submit appointment request <span>→</span>');
        });
    });

    $('.cancel-appointment').on('submit', function (event) {
        if (!window.confirm('Cancel this upcoming appointment?')) event.preventDefault();
    });
    $('.delete-rx').on('submit', function (event) {
        if (!window.confirm('Remove this prescription?')) event.preventDefault();
    });
    $('.pay-form').on('submit', function (event) {
        var amount = Number($(this).find('[name="amount"]').val());
        if (!window.confirm('Process a simulated payment of ₹' + amount.toFixed(2) + '? No real payment will be made.')) {
            event.preventDefault();
        }
    });
    $('.pay-form [name="amount"]').on('input', function () {
        var amount = Number(this.value || 0);
        var due = Number($(this).siblings('.payment-preview').data('due'));
        $(this).siblings('.payment-preview').text('Pay ₹' + amount.toFixed(2) + ' / ₹' + due.toFixed(2) + ' due');
    });

    $('#consultation-charge, #treatment-charge').on('input', function () {
        var total = Number($('#consultation-charge').val() || 0) + Number($('#treatment-charge').val() || 0);
        $('#bill-total').text('Calculated total: ₹' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    });

    var $billAppointment = $('#bill-appointment');
    if ($billAppointment.length) {
        var $billPatient = $('#bill-patient');
        var $billOptions = $billAppointment.find('option').not(':first').clone();
        $billPatient.on('change', function () {
            var patientId = $(this).val();
            $billAppointment.find('option').not(':first').remove();
            $billOptions.each(function () {
                if ($(this).data('patient') == patientId) $billAppointment.append($(this).clone());
            });
            $billAppointment.val('');
            $('#consultation-charge').val('0');
        });
        $billAppointment.on('change', function () {
            var fee = $(this).find(':selected').data('fee');
            if (fee !== undefined) $('#consultation-charge').val(Number(fee).toFixed(2));
        });
    }
}(jQuery));
