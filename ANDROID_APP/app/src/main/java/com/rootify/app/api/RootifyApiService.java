package com.rootify.app.api;

import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;

import java.util.Map;

import okhttp3.MultipartBody;
import okhttp3.RequestBody;
import retrofit2.Call;
import retrofit2.http.Body;
import retrofit2.http.DELETE;
import retrofit2.http.GET;
import retrofit2.http.Multipart;
import retrofit2.http.POST;
import retrofit2.http.PUT;
import retrofit2.http.Part;
import retrofit2.http.Query;

public interface RootifyApiService {

    // Auth
    @POST("auth/register.php")
    Call<ApiResponse<AuthData>> register(@Body Map<String, Object> body);

    @POST("auth/login.php")
    Call<ApiResponse<AuthData>> login(@Body Map<String, Object> body);

    @POST("auth/logout.php")
    Call<ApiResponse<Object>> logout();

    @GET("auth/profile.php")
    Call<ApiResponse<ProfileData>> getProfile();

    @POST("auth/profile.php")
    Call<ApiResponse<Object>> updatePassword(@Body Map<String, Object> body);

    // Patient
    @GET("patient/patient_dashboard.php")
    Call<ApiResponse<PatientDashboardData>> getPatientDashboard();

    @POST("patient/update_profile.php")
    Call<ApiResponse<Object>> updatePatientProfile(@Body Map<String, Object> body);

    @GET("patient/submit_assessment.php")
    Call<ApiResponse<DiagnosticSchemaData>> getDiagnosticQuestions();

    @POST("patient/submit_assessment.php")
    Call<ApiResponse<AssessmentDto>> submitAssessment(@Body Map<String, Object> body);

    @GET("patient/assessment_history.php")
    Call<ApiResponse<AssessmentHistoryData>> getAssessmentHistory();

    // Gallery
    @Multipart
    @POST("gallery/upload_image.php")
    Call<ApiResponse<UploadImageData>> uploadClinicalImage(
            @Part MultipartBody.Part image,
            @Part("angle") RequestBody angle,
            @Part("capture_date") RequestBody captureDate,
            @Part("notes") RequestBody notes
    );

    @GET("gallery/get_images.php")
    Call<ApiResponse<GalleryData>> getClinicalImages(@Query("angle") String angle);

    @POST("gallery/delete_image.php")
    Call<ApiResponse<Object>> deleteClinicalImage(@Body Map<String, Object> body);

    // Appointments
    @GET("appointments/get_doctors.php")
    Call<ApiResponse<DoctorsListData>> getDoctors(@Query("search") String search);

    @GET("appointments/get_available_slots.php")
    Call<ApiResponse<SlotsData>> getAvailableSlots(@Query("doctor_id") long doctorId);

    @POST("appointments/book_appointment.php")
    Call<ApiResponse<Object>> bookAppointment(@Body Map<String, Object> body);

    @POST("appointments/update_appointment.php")
    Call<ApiResponse<Object>> updateAppointment(@Body Map<String, Object> body);

    @GET("appointments/appointment_history.php")
    Call<ApiResponse<AppointmentsData>> getAppointmentHistory(@Query("status") String status);

    // Treatments (Serum Calendar)
    @POST("treatments/add_treatment.php")
    Call<ApiResponse<Object>> addTreatment(@Body Map<String, Object> body);

    @POST("treatments/mark_completed.php")
    Call<ApiResponse<Object>> markTreatmentCompleted(@Body Map<String, Object> body);

    @GET("treatments/get_calendar.php")
    Call<ApiResponse<CalendarData>> getTreatmentCalendar(@Query("month") String month);

    // Doctor
    @GET("doctor/doctor_dashboard.php")
    Call<ApiResponse<DoctorDashboardData>> getDoctorDashboard();

    @GET("doctor/get_patients.php")
    Call<ApiResponse<DoctorPatientsData>> getDoctorPatients(@Query("search") String search);

    @GET("doctor/get_patient_details.php")
    Call<ApiResponse<PatientDetailData>> getPatientDetails(@Query("patient_id") long patientId);

    @GET("doctor/manage_slots.php")
    Call<ApiResponse<SlotsData>> getDoctorSlots();

    @POST("doctor/manage_slots.php")
    Call<ApiResponse<Object>> createDoctorSlot(@Body Map<String, Object> body);

    @PUT("doctor/manage_slots.php")
    Call<ApiResponse<Object>> updateDoctorSlot(@Body Map<String, Object> body);

    @DELETE("doctor/manage_slots.php")
    Call<ApiResponse<Object>> deleteDoctorSlot(@Query("slot_id") long slotId);

    @GET("doctor/manage_appointments.php")
    Call<ApiResponse<AppointmentsData>> getDoctorAppointments(@Query("status") String status);

    @POST("doctor/manage_appointments.php")
    Call<ApiResponse<Object>> manageDoctorAppointment(@Body Map<String, Object> body);

    @GET("doctor/doctor_profile.php")
    Call<ApiResponse<DoctorProfileData>> getDoctorProfile();

    @POST("doctor/doctor_profile.php")
    Call<ApiResponse<Object>> updateDoctorProfile(@Body Map<String, Object> body);
}
