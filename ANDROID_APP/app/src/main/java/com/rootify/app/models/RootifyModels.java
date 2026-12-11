package com.rootify.app.models;

import com.google.gson.annotations.SerializedName;
import java.util.List;
import java.util.Map;

public class RootifyModels {

    public static class AuthData {
        @SerializedName("token") public String token;
        @SerializedName("user") public UserDto user;
    }

    public static class UserDto {
        @SerializedName("id") public long id;
        @SerializedName("full_name") public String fullName;
        @SerializedName("email") public String email;
        @SerializedName("phone") public String phone;
        @SerializedName("role") public String role;
        @SerializedName("profile_image_url") public String profileImageUrl;
        @SerializedName("unread_notifications") public int unreadNotifications;
        @SerializedName("profile") public Map<String, Object> profile;
    }

    public static class ProfileData {
        @SerializedName("user") public UserDto user;
    }

    public static class PatientDashboardData {
        @SerializedName("welcome_message") public String welcomeMessage;
        @SerializedName("patient") public UserDto patient;
        @SerializedName("latest_assessment") public AssessmentDto latestAssessment;
        @SerializedName("latest_image") public ClinicalImageDto latestImage;
        @SerializedName("treatment_compliance") public ComplianceSummaryDto treatmentCompliance;
        @SerializedName("daily_reminders") public List<TreatmentDto> dailyReminders;
        @SerializedName("upcoming_appointments") public List<AppointmentDto> upcomingAppointments;
    }

    public static class ComplianceSummaryDto {
        @SerializedName("compliance_percentage") public double compliancePercentage;
        @SerializedName("completed_days") public int completedDays;
        @SerializedName("scheduled_days") public int scheduledDays;
        @SerializedName("daily_streak") public int dailyStreak;
        @SerializedName("active_treatments") public int activeTreatments;
    }

    public static class DiagnosticSchemaData {
        @SerializedName("disclaimer") public String disclaimer;
        @SerializedName("max_score") public int maxScore;
        @SerializedName("questions") public List<QuestionDto> questions;
    }

    public static class QuestionDto {
        @SerializedName("number") public int number;
        @SerializedName("topic") public String topic;
        @SerializedName("question") public String question;
        @SerializedName("options") public List<OptionDto> options;
        public String selectedOptionKey; // client state
    }

    public static class OptionDto {
        @SerializedName("key") public String key;
        @SerializedName("label") public String label;
        @SerializedName("points") public int points;
    }

    public static class AssessmentDto {
        @SerializedName("id") public long id;
        @SerializedName("assessment_id") public long assessmentId;
        @SerializedName("total_score") public int totalScore;
        @SerializedName("max_score") public int maxScore;
        @SerializedName("risk_tier") public String riskTier;
        @SerializedName("explanation") public String explanation;
        @SerializedName("recommendations") public String recommendations;
        @SerializedName("disclaimer") public String disclaimer;
        @SerializedName("assessed_at") public String assessedAt;
        @SerializedName("answers") public List<AnswerDetailDto> answers;
    }

    public static class AnswerDetailDto {
        @SerializedName("question_number") public int questionNumber;
        @SerializedName("question_text") public String questionText;
        @SerializedName("option_label") public String optionLabel;
        @SerializedName("score_points") public int scorePoints;
    }

    public static class AssessmentHistoryData {
        @SerializedName("total_count") public int totalCount;
        @SerializedName("assessments") public List<AssessmentDto> assessments;
    }

    public static class ClinicalImageDto {
        @SerializedName("id") public long id;
        @SerializedName("patient_id") public long patientId;
        @SerializedName("angle") public String angle;
        @SerializedName("image_path") public String imagePath;
        @SerializedName("image_url") public String imageUrl;
        @SerializedName("capture_date") public String captureDate;
        @SerializedName("notes") public String notes;
    }

    public static class UploadImageData {
        @SerializedName("image") public ClinicalImageDto image;
    }

    public static class GalleryData {
        @SerializedName("total_count") public int totalCount;
        @SerializedName("images") public List<ClinicalImageDto> images;
    }

    public static class DoctorDto {
        @SerializedName("id") public long id;
        @SerializedName("full_name") public String fullName;
        @SerializedName("qualification") public String qualification;
        @SerializedName("specialization") public String specialization;
        @SerializedName("years_of_experience") public int yearsOfExperience;
        @SerializedName("clinic_name") public String clinicName;
        @SerializedName("consultation_fee") public double consultationFee;
        @SerializedName("bio") public String bio;
        @SerializedName("available_slots_count") public int availableSlotsCount;
    }

    public static class DoctorsListData {
        @SerializedName("doctors") public List<DoctorDto> doctors;
    }

    public static class SlotDto {
        @SerializedName("id") public long id;
        @SerializedName("doctor_id") public long doctorId;
        @SerializedName("doctor_name") public String doctorName;
        @SerializedName("specialization") public String specialization;
        @SerializedName("clinic_name") public String clinicName;
        @SerializedName("slot_date") public String slotDate;
        @SerializedName("start_time") public String startTime;
        @SerializedName("end_time") public String endTime;
        @SerializedName("is_booked") public int isBooked;
        @SerializedName("slot_notes") public String slotNotes;
        @SerializedName("patient_name") public String patientName;
        @SerializedName("appointment_status") public String appointmentStatus;
    }

    public static class SlotsData {
        @SerializedName("slots") public List<SlotDto> slots;
    }

    public static class AppointmentDto {
        @SerializedName("id") public long id;
        @SerializedName("patient_id") public long patientId;
        @SerializedName("doctor_id") public long doctorId;
        @SerializedName("doctor_name") public String doctorName;
        @SerializedName("patient_name") public String patientName;
        @SerializedName("patient_risk_tier") public String patientRiskTier;
        @SerializedName("specialization") public String specialization;
        @SerializedName("clinic_name") public String clinicName;
        @SerializedName("appointment_date") public String appointmentDate;
        @SerializedName("start_time") public String startTime;
        @SerializedName("end_time") public String endTime;
        @SerializedName("status") public String status;
        @SerializedName("reason") public String reason;
        @SerializedName("doctor_notes") public String doctorNotes;
        @SerializedName("clinical_summary") public String clinicalSummary;
    }

    public static class AppointmentsData {
        @SerializedName("appointments") public List<AppointmentDto> appointments;
    }

    public static class TreatmentDto {
        @SerializedName("id") public long id;
        @SerializedName("treatment_name") public String treatmentName;
        @SerializedName("prescribed_by") public String prescribedBy;
        @SerializedName("frequency_per_day") public int frequencyPerDay;
        @SerializedName("schedule_time") public String scheduleTime;
        @SerializedName("start_date") public String startDate;
        @SerializedName("instructions") public String instructions;
        @SerializedName("compliance_pct") public double compliancePct;
        @SerializedName("today_status") public String todayStatus;
    }

    public static class CalendarDayDto {
        @SerializedName("date") public String date;
        @SerializedName("day") public int day;
        @SerializedName("status") public String status;
    }

    public static class CalendarData {
        @SerializedName("month") public String month;
        @SerializedName("scheduled_days") public int scheduledDays;
        @SerializedName("completed_days") public int completedDays;
        @SerializedName("compliance_percentage") public double compliancePercentage;
        @SerializedName("daily_streak") public int dailyStreak;
        @SerializedName("treatments") public List<TreatmentDto> treatments;
        @SerializedName("calendar_days") public List<CalendarDayDto> calendarDays;
    }

    public static class DoctorDashboardData {
        @SerializedName("restricted") public boolean restricted;
        @SerializedName("verification_status") public String verificationStatus;
        @SerializedName("doctor") public DoctorDto doctor;
        @SerializedName("metrics") public DoctorMetricsDto metrics;
        @SerializedName("pending_requests_list") public List<AppointmentDto> pendingRequestsList;
    }

    public static class DoctorMetricsDto {
        @SerializedName("total_patients") public int totalPatients;
        @SerializedName("authorized_patients") public int authorizedPatients;
        @SerializedName("pending_requests") public int pendingRequests;
        @SerializedName("todays_appointments") public int todaysAppointments;
        @SerializedName("upcoming_appointments") public int upcomingAppointments;
        @SerializedName("completed_consultations") public int completedConsultations;
    }

    public static class PatientSummaryDto {
        @SerializedName("id") public long id;
        @SerializedName("full_name") public String fullName;
        @SerializedName("email") public String email;
        @SerializedName("phone") public String phone;
        @SerializedName("age") public Integer age;
        @SerializedName("gender") public String gender;
        @SerializedName("latest_risk_tier") public String latestRiskTier;
        @SerializedName("latest_score") public Integer latestScore;
        @SerializedName("total_images") public int totalImages;
        @SerializedName("compliance_percentage") public double compliancePercentage;
    }

    public static class DoctorPatientsData {
        @SerializedName("patients") public List<PatientSummaryDto> patients;
    }

    public static class PatientDetailData {
        @SerializedName("patient") public PatientSummaryDto patient;
        @SerializedName("latest_assessment") public AssessmentDto latestAssessment;
        @SerializedName("clinical_images") public List<ClinicalImageDto> clinicalImages;
        @SerializedName("treatment_compliance") public CalendarData treatmentCompliance;
        @SerializedName("appointments") public List<AppointmentDto> appointments;
    }

    public static class DoctorProfileData {
        @SerializedName("doctor") public UserDto doctor;
    }
}
