package com.example.BugTrackingSystem.controller;

import com.example.BugTrackingSystem.model.Request;
import com.example.BugTrackingSystem.repository.RequestRepository;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.*;

import java.util.ArrayList;
import java.util.List;

@RestController
@RequestMapping("/request")
public class RequestController {

    @Autowired
    RequestRepository requestRepository;

    @PostMapping("/create")
    public ResponseEntity<String> createRequest(@RequestBody Request request)
    {
        try {
            requestRepository.saveRequest(request);
            return new ResponseEntity<>("Request submitted successfully", HttpStatus.CREATED);
        }
        catch (Exception e)
        {
            System.out.println(e);
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @GetMapping("/AllRequests")
    public ResponseEntity<List<Request>> getAllRequests()
    {
        try {
            List<Request> requests = new ArrayList<>();
            requestRepository.findAllRequests().forEach(requests::add);
            if (requests.isEmpty())
            {
                return new ResponseEntity<>(HttpStatus.NO_CONTENT);
            }
            return new ResponseEntity<>(requests, HttpStatus.OK);
        }
        catch (Exception e)
        {
            return new ResponseEntity<>(null, HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }

    @DeleteMapping("/delete/{request_id}")
    public ResponseEntity<String> deleteRequest(@PathVariable("request_id") Long requestId)
    {
        try {
            requestRepository.deleteRequestById(requestId);
            return new ResponseEntity<>("Request deleted successfully", HttpStatus.OK);
        }
        catch (Exception e)
        {
            return new ResponseEntity<>(HttpStatus.INTERNAL_SERVER_ERROR);
        }
    }
}
