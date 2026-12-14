package com.example.BugTrackingSystem.repository;

import com.example.BugTrackingSystem.model.Request;

import java.util.List;

public interface RequestRepository {

    public int saveRequest(Request request);

    public List<Request> findAllRequests();

    public int deleteRequestById(Long requestId);
}
