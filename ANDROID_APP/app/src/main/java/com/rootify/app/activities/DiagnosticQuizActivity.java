package com.rootify.app.activities;

import android.os.Bundle;
import android.view.View;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.google.android.material.button.MaterialButton;
import com.rootify.app.R;
import com.rootify.app.adapters.QuestionAdapter;
import com.rootify.app.api.ApiClient;
import com.rootify.app.models.ApiResponse;
import com.rootify.app.models.RootifyModels.*;
import com.rootify.app.utils.ErrorUtils;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class DiagnosticQuizActivity extends AppCompatActivity {

    private RecyclerView rvQuestions;
    private TextView tvResultBanner;
    private MaterialButton btnSubmit;
    private final List<QuestionDto> questionList = new ArrayList<>();
    private QuestionAdapter adapter;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_diagnostic_quiz);

        rvQuestions = findViewById(R.id.rvDiagnosticQuestions);
        tvResultBanner = findViewById(R.id.tvQuizResultBanner);
        btnSubmit = findViewById(R.id.btnSubmitAssessment);

        rvQuestions.setLayoutManager(new LinearLayoutManager(this));
        adapter = new QuestionAdapter(questionList);
        rvQuestions.setAdapter(adapter);

        btnSubmit.setOnClickListener(v -> submitAnswers());
        loadQuestions();
        loadLatestHistory();
    }

    private void loadQuestions() {
        ApiClient.getService(this).getDiagnosticQuestions().enqueue(new Callback<ApiResponse<DiagnosticSchemaData>>() {
            @Override
            public void onResponse(Call<ApiResponse<DiagnosticSchemaData>> call, Response<ApiResponse<DiagnosticSchemaData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    questionList.clear();
                    if (response.body().data.questions != null) {
                        questionList.addAll(response.body().data.questions);
                    }
                    adapter.notifyDataSetChanged();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<DiagnosticSchemaData>> call, Throwable t) {
                Toast.makeText(DiagnosticQuizActivity.this, "Failed to load questions", Toast.LENGTH_SHORT).show();
            }
        });
    }

    private void loadLatestHistory() {
        ApiClient.getService(this).getAssessmentHistory().enqueue(new Callback<ApiResponse<AssessmentHistoryData>>() {
            @Override
            public void onResponse(Call<ApiResponse<AssessmentHistoryData>> call, Response<ApiResponse<AssessmentHistoryData>> response) {
                if (response.isSuccessful() && response.body() != null && response.body().data != null
                        && response.body().data.assessments != null && !response.body().data.assessments.isEmpty()) {
                    AssessmentDto latest = response.body().data.assessments.get(0);
                    showBanner(latest);
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<AssessmentHistoryData>> call, Throwable t) { }
        });
    }

    private void submitAnswers() {
        List<Map<String, Object>> answers = new ArrayList<>();
        for (QuestionDto q : questionList) {
            if (q.selectedOptionKey == null || q.selectedOptionKey.isEmpty()) {
                Toast.makeText(this, "Please answer question " + q.number, Toast.LENGTH_SHORT).show();
                rvQuestions.scrollToPosition(q.number - 1);
                return;
            }
            Map<String, Object> item = new HashMap<>();
            item.put("question_number", q.number);
            item.put("selected_option", q.selectedOptionKey);
            answers.add(item);
        }

        if (answers.size() != 13) {
            Toast.makeText(this, "All 13 questions must be answered", Toast.LENGTH_SHORT).show();
            return;
        }

        btnSubmit.setEnabled(false);
        Map<String, Object> body = new HashMap<>();
        body.put("answers", answers);

        ApiClient.getService(this).submitAssessment(body).enqueue(new Callback<ApiResponse<AssessmentDto>>() {
            @Override
            public void onResponse(Call<ApiResponse<AssessmentDto>> call, Response<ApiResponse<AssessmentDto>> response) {
                btnSubmit.setEnabled(true);
                if (response.isSuccessful() && response.body() != null && response.body().success) {
                    showBanner(response.body().data);
                    Toast.makeText(DiagnosticQuizActivity.this, "Assessment saved!", Toast.LENGTH_SHORT).show();
                } else {
                    Toast.makeText(DiagnosticQuizActivity.this, ErrorUtils.parseError(response), Toast.LENGTH_LONG).show();
                }
            }

            @Override
            public void onFailure(Call<ApiResponse<AssessmentDto>> call, Throwable t) {
                btnSubmit.setEnabled(true);
                Toast.makeText(DiagnosticQuizActivity.this, "Error: " + t.getMessage(), Toast.LENGTH_SHORT).show();
            }
        });
    }

    private void showBanner(AssessmentDto res) {
        tvResultBanner.setVisibility(View.VISIBLE);
        tvResultBanner.setText("Latest Result: " + res.riskTier + " Risk (" + res.totalScore + "/" + res.maxScore + ")\n"
                + res.explanation + "\n\nNote: " + (res.recommendations != null ? res.recommendations : ""));
    }
}
