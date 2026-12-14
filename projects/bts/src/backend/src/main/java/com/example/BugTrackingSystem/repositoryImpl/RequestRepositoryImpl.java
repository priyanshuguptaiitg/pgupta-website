package com.example.BugTrackingSystem.repositoryImpl;

import com.example.BugTrackingSystem.model.Request;
import com.example.BugTrackingSystem.repository.RequestRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.jdbc.core.BeanPropertyRowMapper;
import org.springframework.jdbc.core.JdbcTemplate;
import org.springframework.stereotype.Repository;

import java.time.LocalTime;
import java.util.List;

@Repository
public class RequestRepositoryImpl implements RequestRepository {

    @Autowired
    private JdbcTemplate jdbcTemplate;

    @Override
    public int saveRequest(Request request) {
        return jdbcTemplate.update("INSERT INTO requests(user_user_id, request_description, request_type, request_time) VALUES(?,?,?,?)",
                new Object[]{request.getUser().getUserId(), request.getRequestDescription(),
                        request.getRequestType().getValue(), LocalTime.now()});
    }

    @Override
    public List<Request> findAllRequests() {
        return jdbcTemplate.query(
                "SELECT r.*, u.user_name AS requester_name FROM requests r LEFT JOIN users u ON r.user_user_id = u.user_id",
                BeanPropertyRowMapper.newInstance(Request.class));
    }

    @Override
    public int deleteRequestById(Long requestId) {
        return jdbcTemplate.update("DELETE FROM requests WHERE request_id=?", requestId);
    }
}
